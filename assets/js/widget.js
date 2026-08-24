( function( $, window ) {
	'use strict';

	const clamp = ( value, minimum = 0, maximum = 1 ) => Math.max( minimum, Math.min( maximum, value ) );
	const mix = ( start, end, progress ) => start + ( end - start ) * progress;
	const numeric = ( value, fallback = 0 ) => {
		const parsed = Number.parseFloat( value );
		return Number.isFinite( parsed ) ? parsed : fallback;
	};

	class CodexGridZoomGalleryHandler extends elementorModules.frontend.handlers.Base {
		onInit() {
			super.onInit();
			this.root = this.$element[ 0 ].querySelector( '.cgzg-widget' );
			this.destroyed = false;

			if ( ! this.root ) {
				return;
			}

			this.stage = this.root.querySelector( '.cgzg-stage' );
			this.gallery = this.root.querySelector( '.cgzg-gallery' );
			this.items = Array.from( this.root.querySelectorAll( '.cgzg-item' ) );
			this.images = Array.from( this.root.querySelectorAll( '.cgzg-image' ) );
			this.caption = this.root.querySelector( '.cgzg-caption' );
			this.settings = this.readSettings();
			this.geometry = null;
			this.nativeScrollHandler = null;
			this.nativeScrollFrame = null;
			this.smoothingFrame = null;
			this.nativeDistance = 0;
			this.nativeSmoothing = 0;
			this.currentProgress = 0;
			this.targetProgress = 0;
			this.lastSmoothingTime = 0;
			this.resizeTimer = null;
			this.resizeHandler = this.onResize.bind( this );

			this.updateViewportWidth();
			window.addEventListener( 'resize', this.resizeHandler, { passive: true } );

			this.waitForStableLayout().then( () => {
				if ( this.destroyed ) {
					return;
				}

				window.requestAnimationFrame( () => {
					window.requestAnimationFrame( () => {
						if ( ! this.destroyed ) {
							this.setup();
						}
					} );
				} );
			} );
		}

		updateViewportWidth() {
			const width = document.documentElement.clientWidth || window.innerWidth;
			this.root.style.setProperty( '--cgzg-viewport-width', `${ width }px` );
		}

		readSettings() {
			try {
				return JSON.parse( this.root.getAttribute( 'data-cgzg-settings' ) || '{}' );
			} catch ( error ) {
				return {};
			}
		}

		waitForStableLayout() {
			const imagePromises = this.images.map( ( image ) => {
				if ( image.complete ) {
					return image.decode ? image.decode().catch( () => undefined ) : Promise.resolve();
				}

				return new Promise( ( resolve ) => {
					image.addEventListener( 'load', resolve, { once: true } );
					image.addEventListener( 'error', resolve, { once: true } );
				} );
			} );
			const fontPromise = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
			const settled = Promise.allSettled( [ ...imagePromises, fontPromise ] );
			const boundedWait = new Promise( ( resolve ) => window.setTimeout( resolve, 450 ) );

			return Promise.race( [ settled, boundedWait ] );
		}

		isEditor() {
			return document.body.classList.contains( 'elementor-editor-active' ) ||
				( window.elementorFrontend && typeof window.elementorFrontend.isEditMode === 'function' && window.elementorFrontend.isEditMode() );
		}

		setup() {
			this.cleanupAnimation();
			this.resetInlineStyles();
			this.root.classList.remove( 'cgzg-widget--static', 'cgzg-widget--editor' );
			this.gallery.classList.remove( 'cgzg-gallery--final' );

			if ( this.isEditor() ) {
				this.root.classList.add( 'cgzg-widget--editor' );
				return;
			}

			const mobileBehavior = this.settings.mobileBehavior || 'static';
			const minimumWidth = mobileBehavior === 'animate' ? 0 : 768;
			const reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

			if ( reducedMotion || window.innerWidth < minimumWidth ) {
				this.applyStaticState();
				return;
			}

			this.buildAnimation();
		}

		measureItems( stageRect ) {
			return this.items.map( ( item ) => {
				const rect = item.getBoundingClientRect();
				const style = window.getComputedStyle( item );
				return {
					x: rect.left - stageRect.left,
					y: rect.top - stageRect.top,
					width: rect.width,
					height: rect.height,
					radius: numeric( style.borderTopLeftRadius ),
					brightness: numeric( this.root.style.getPropertyValue( '--cgzg-final-brightness' ), 0.65 )
				};
			} );
		}

		buildAnimation() {
			if ( ! this.stage || ! this.gallery || ! this.items.length ) {
				return;
			}

			const stageRect = this.stage.getBoundingClientRect();
			if ( stageRect.width < 2 || stageRect.height < 2 ) {
				this.resizeTimer = window.setTimeout( () => this.setup(), 120 );
				return;
			}

			this.gallery.classList.remove( 'cgzg-gallery--final' );
			const initialItems = this.measureItems( stageRect ).map( ( item ) => ( { ...item, brightness: 1 } ) );

			this.gallery.classList.add( 'cgzg-gallery--final' );
			const finalItems = this.measureItems( stageRect );
			let finalCaption = null;
			if ( this.caption ) {
				const captionRect = this.caption.getBoundingClientRect();
				finalCaption = {
					x: captionRect.left - stageRect.left,
					y: captionRect.top - stageRect.top,
					width: captionRect.width,
					height: captionRect.height
				};
			}
			this.gallery.classList.remove( 'cgzg-gallery--final' );

			const zoom = clamp( Number( this.settings.imageZoom ) || 2, 1, 3 );
			this.geometry = {
				initialItems,
				finalItems,
				zoom,
				caption: finalCaption ? {
					...finalCaption,
					startY: stageRect.height + Math.min( stageRect.height * 0.25, 260 )
				} : null
			};

			this.gallery.style.display = 'block';
			this.gallery.style.width = `${ stageRect.width }px`;
			this.gallery.style.height = `${ stageRect.height }px`;
			this.items.forEach( ( item ) => {
				item.style.position = 'absolute';
				item.style.margin = '0';
			} );

			if ( this.caption && finalCaption ) {
				this.caption.style.top = '0';
				this.caption.style.left = '0';
				this.caption.style.margin = '0';
				this.caption.style.width = `${ finalCaption.width }px`;
				this.caption.style.height = `${ finalCaption.height }px`;
			}

			const distance = clamp( Number( this.settings.scrollDistance ) || 300, 100, 600 );
			const smoothing = clamp( Number( this.settings.continuity ) || 0.18, 0.05, 0.5 );
			this.attachNativeScroll( distance, smoothing );
		}

		attachNativeScroll( distance, smoothing ) {
			this.nativeDistance = distance;
			this.nativeSmoothing = smoothing;
			this.nativeScrollHandler = () => {
				if ( this.nativeScrollFrame ) {
					return;
				}

				this.nativeScrollFrame = window.requestAnimationFrame( () => {
					this.nativeScrollFrame = null;
					this.updateNativeProgress();
				} );
			};

			window.addEventListener( 'scroll', this.nativeScrollHandler, { passive: true } );
			this.updateNativeProgress( true );
		}

		updateNativeProgress( immediate = false ) {
			if ( ! this.root || ! this.geometry || ! this.nativeDistance ) {
				return;
			}

			const scrollPosition = window.scrollY || window.pageYOffset || 0;
			const sectionTop = scrollPosition + this.root.getBoundingClientRect().top;
			const distancePixels = Math.max( 1, window.innerHeight * ( this.nativeDistance / 100 ) );
			const progress = clamp( ( scrollPosition - sectionTop ) / distancePixels );

			this.root.dataset.cgzgProgress = progress.toFixed( 4 );
			this.root.dataset.cgzgStart = String( Math.round( sectionTop ) );
			this.root.dataset.cgzgEnd = String( Math.round( sectionTop + distancePixels ) );
			this.targetProgress = progress;

			if ( immediate || this.nativeSmoothing <= 0 ) {
				this.currentProgress = progress;
				this.renderFrame( progress );
				return;
			}

			this.startSmoothing();
		}

		startSmoothing() {
			if ( this.smoothingFrame ) {
				return;
			}

			this.lastSmoothingTime = window.performance.now();
			const tick = ( time ) => {
				this.smoothingFrame = null;
				const elapsed = Math.max( 1, time - this.lastSmoothingTime );
				this.lastSmoothingTime = time;
				const duration = Math.max( 80, this.nativeSmoothing * 1000 );
				const amount = 1 - Math.exp( -elapsed * 5 / duration );
				this.currentProgress += ( this.targetProgress - this.currentProgress ) * amount;

				if ( Math.abs( this.targetProgress - this.currentProgress ) < 0.0005 ) {
					this.currentProgress = this.targetProgress;
				}

				this.renderFrame( this.currentProgress );
				if ( this.currentProgress !== this.targetProgress ) {
					this.smoothingFrame = window.requestAnimationFrame( tick );
				}
			};

			this.smoothingFrame = window.requestAnimationFrame( tick );
		}

		renderFrame( progress ) {
			if ( ! this.geometry ) {
				return;
			}

			const value = clamp( progress );
			this.root.dataset.cgzgRendered = value.toFixed( 4 );
			this.items.forEach( ( item, index ) => {
				const start = this.geometry.initialItems[ index ];
				const end = this.geometry.finalItems[ index ];
				if ( ! start || ! end ) {
					return;
				}

				item.style.left = `${ mix( start.x, end.x, value ) }px`;
				item.style.top = `${ mix( start.y, end.y, value ) }px`;
				item.style.width = `${ mix( start.width, end.width, value ) }px`;
				item.style.height = `${ mix( start.height, end.height, value ) }px`;
				item.style.borderRadius = `${ mix( start.radius, end.radius, value ) }px`;
				item.style.filter = `brightness(${ mix( start.brightness, end.brightness, value ) })`;
				const image = this.images[ index ];
				if ( image ) {
					image.style.transform = `scale(${ mix( this.geometry.zoom, 1, value ) })`;
				}
			} );

			if ( this.caption && this.geometry.caption ) {
				const caption = this.geometry.caption;
				this.caption.style.transform = `translate3d(${ caption.x }px, ${ mix( caption.startY, caption.y, value ) }px, 0)`;
				this.caption.style.opacity = String( value );
			}
		}

		applyStaticState() {
			this.cleanupAnimation();
			this.resetInlineStyles();
			this.root.classList.remove( 'cgzg-widget--editor' );
			this.root.classList.add( 'cgzg-widget--static' );
		}

		resetInlineStyles() {
			if ( ! this.gallery ) {
				return;
			}

			[ 'display', 'width', 'height' ].forEach( ( property ) => this.gallery.style.removeProperty( property ) );
			this.items.forEach( ( item ) => {
				[ 'position', 'margin', 'left', 'top', 'width', 'height', 'border-radius', 'filter' ].forEach( ( property ) => item.style.removeProperty( property ) );
			} );
			this.images.forEach( ( image ) => image.style.removeProperty( 'transform' ) );
			if ( this.caption ) {
				[ 'top', 'left', 'margin', 'width', 'height', 'transform', 'opacity' ].forEach( ( property ) => this.caption.style.removeProperty( property ) );
			}
			this.geometry = null;
		}

		cleanupAnimation() {
			if ( this.nativeScrollHandler ) {
				window.removeEventListener( 'scroll', this.nativeScrollHandler );
				this.nativeScrollHandler = null;
			}

			if ( this.nativeScrollFrame ) {
				window.cancelAnimationFrame( this.nativeScrollFrame );
				this.nativeScrollFrame = null;
			}

			if ( this.smoothingFrame ) {
				window.cancelAnimationFrame( this.smoothingFrame );
				this.smoothingFrame = null;
			}

			this.nativeDistance = 0;
			this.currentProgress = 0;
			this.targetProgress = 0;
		}

		onResize() {
			window.clearTimeout( this.resizeTimer );
			this.resizeTimer = window.setTimeout( () => {
				if ( ! this.destroyed ) {
					this.updateViewportWidth();
					this.setup();
				}
			}, 240 );
		}

		onDestroy() {
			this.destroyed = true;
			window.clearTimeout( this.resizeTimer );
			window.removeEventListener( 'resize', this.resizeHandler );
			this.cleanupAnimation();
			this.resetInlineStyles();
			if ( this.root ) {
				this.root.classList.remove( 'cgzg-widget--static', 'cgzg-widget--editor' );
			}
			super.onDestroy();
		}
	}

	window.CodexGridZoomGalleryHandler = CodexGridZoomGalleryHandler;

	$( window ).on( 'elementor/frontend/init', () => {
		const addHandler = ( $element ) => {
			elementorFrontend.elementsHandler.addHandler( CodexGridZoomGalleryHandler, {
				$element
			} );
		};

		elementorFrontend.hooks.addAction( 'frontend/element_ready/cgzg-grid-zoom-gallery.default', addHandler );
	} );
}( jQuery, window ) );
