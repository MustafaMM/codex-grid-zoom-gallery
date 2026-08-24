<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Widget_Base;

class Codex_Grid_Zoom_Gallery_Widget extends Widget_Base {

	public function get_name() {
		return 'cgzg-grid-zoom-gallery';
	}

	public function get_title() {
		return esc_html__( 'Grid Zoom Gallery', 'codex-grid-zoom-gallery' );
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_categories() {
		return array( 'basic' );
	}

	public function get_keywords() {
		return array( 'grid', 'gallery', 'scroll', 'zoom', 'fullscreen', 'gsap', 'story' );
	}

	public function get_script_depends() {
		return array( 'cgzg-gsap', 'cgzg-scrolltrigger', 'cgzg-flip', 'cgzg-widget' );
	}

	public function get_style_depends() {
		return array( 'cgzg-widget' );
	}

	protected function register_controls() {
		$this->register_content_controls();
		$this->register_motion_controls();
		$this->register_gallery_controls();
		$this->register_caption_controls();
	}

	private function register_content_controls() {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => esc_html__( 'Content', 'codex-grid-zoom-gallery' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'image',
			array(
				'label'   => esc_html__( 'Image', 'codex-grid-zoom-gallery' ),
				'type'    => Controls_Manager::MEDIA,
				'dynamic' => array( 'active' => true ),
			)
		);

		$repeater->add_control(
			'label',
			array(
				'label'       => esc_html__( 'Editor label', 'codex-grid-zoom-gallery' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Grid image', 'codex-grid-zoom-gallery' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'alt',
			array(
				'label'       => esc_html__( 'Alternative text', 'codex-grid-zoom-gallery' ),
				'type'        => Controls_Manager::TEXT,
				'description' => esc_html__( 'Leave empty when the image is decorative.', 'codex-grid-zoom-gallery' ),
				'label_block' => true,
			)
		);

		$repeater->add_control(
			'position',
			array(
				'label'   => esc_html__( 'Focal position', 'codex-grid-zoom-gallery' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'center center',
				'options' => array(
					'center center' => esc_html__( 'Center', 'codex-grid-zoom-gallery' ),
					'center top'    => esc_html__( 'Top', 'codex-grid-zoom-gallery' ),
					'center bottom' => esc_html__( 'Bottom', 'codex-grid-zoom-gallery' ),
					'left center'   => esc_html__( 'Left', 'codex-grid-zoom-gallery' ),
					'right center'  => esc_html__( 'Right', 'codex-grid-zoom-gallery' ),
				),
			)
		);

		$defaults = array();
		for ( $i = 1; $i <= 9; $i++ ) {
			$defaults[] = array(
				'label'    => sprintf( esc_html__( 'Grid image %d', 'codex-grid-zoom-gallery' ), $i ),
				'alt'      => '',
				'position' => 'center center',
				'image'    => array(
					'id'  => 0,
					'url' => CGZG_URL . 'assets/demo/' . sprintf( '%02d.svg', $i ),
				),
			);
		}

		$this->add_control(
			'items',
			array(
				'label'       => esc_html__( 'Grid images', 'codex-grid-zoom-gallery' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'default'     => $defaults,
				'title_field' => '{{{ label }}}',
				'description' => esc_html__( 'Use nine images for the intended 3x3 composition. Extra images are ignored.', 'codex-grid-zoom-gallery' ),
			)
		);

		$this->add_control(
			'featured_index',
			array(
				'label'       => esc_html__( 'Featured image number', 'codex-grid-zoom-gallery' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 9,
				'step'        => 1,
				'default'     => 5,
				'description' => esc_html__( 'This image is automatically placed in the center cell and becomes the final full-screen image.', 'codex-grid-zoom-gallery' ),
			)
		);

		$this->add_control(
			'caption',
			array(
				'label'   => esc_html__( 'Caption', 'codex-grid-zoom-gallery' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 8,
				'default' => esc_html__( 'Devoid of inherent knowledge, the language model relies solely on probabilities to craft a peculiar vision. As a result, the earrings hang in curious defiance of physics, inviting us to ponder the implications of relinquishing human understanding in the pursuit of artificial creativity.', 'codex-grid-zoom-gallery' ),
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->add_control(
			'aria_label',
			array(
				'label'       => esc_html__( 'Section accessibility label', 'codex-grid-zoom-gallery' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Expanding image grid story', 'codex-grid-zoom-gallery' ),
				'label_block' => true,
			)
		);

		$this->end_controls_section();
	}

	private function register_motion_controls() {
		$this->start_controls_section(
			'motion_section',
			array(
				'label' => esc_html__( 'Motion', 'codex-grid-zoom-gallery' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'scroll_distance',
			array(
				'label'       => esc_html__( 'Scroll distance', 'codex-grid-zoom-gallery' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array( '%' => array( 'min' => 100, 'max' => 600, 'step' => 25 ) ),
				'default'     => array( 'unit' => '%', 'size' => 300 ),
				'description' => esc_html__( '300% matches the reference and pins for roughly three viewport heights.', 'codex-grid-zoom-gallery' ),
			)
		);

		$this->add_control(
			'scroll_continuity',
			array(
				'label'       => esc_html__( 'Scroll continuity', 'codex-grid-zoom-gallery' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0.05,
				'max'         => 0.5,
				'step'        => 0.01,
				'default'     => 0.18,
				'description' => esc_html__( 'A short local ease, in seconds, that lets the motion decelerate after scrolling stops.', 'codex-grid-zoom-gallery' ),
			)
		);

		$this->add_control(
			'image_zoom',
			array(
				'label'   => esc_html__( 'Starting image zoom', 'codex-grid-zoom-gallery' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 3,
				'step'    => 0.05,
				'default' => 2,
			)
		);

		$this->add_control(
			'mobile_behavior',
			array(
				'label'   => esc_html__( 'Phones', 'codex-grid-zoom-gallery' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'static',
				'options' => array(
					'static'  => esc_html__( 'Static final panel', 'codex-grid-zoom-gallery' ),
					'animate' => esc_html__( 'Run full animation', 'codex-grid-zoom-gallery' ),
				),
			)
		);

		$this->end_controls_section();
	}

	private function register_gallery_controls() {
		$this->start_controls_section(
			'gallery_style_section',
			array(
				'label' => esc_html__( 'Gallery', 'codex-grid-zoom-gallery' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'background_color',
			array(
				'label'     => esc_html__( 'Background', 'codex-grid-zoom-gallery' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#131417',
				'selectors' => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-background: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'tile_width',
			array(
				'label'      => esc_html__( 'Tile width', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vw' ),
				'range'      => array( 'vw' => array( 'min' => 20, 'max' => 60, 'step' => 1 ) ),
				'default'         => array( 'unit' => 'vw', 'size' => 33 ),
				'tablet_default'  => array( 'unit' => 'vw', 'size' => 38 ),
				'mobile_default'  => array( 'unit' => 'vw', 'size' => 45 ),
				'selectors'       => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-tile-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'tile_height',
			array(
				'label'      => esc_html__( 'Tile height', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh' ),
				'range'      => array( 'vh' => array( 'min' => 18, 'max' => 60, 'step' => 1 ) ),
				'default'         => array( 'unit' => 'vh', 'size' => 33 ),
				'tablet_default'  => array( 'unit' => 'vh', 'size' => 30 ),
				'mobile_default'  => array( 'unit' => 'vh', 'size' => 28 ),
				'selectors'       => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-tile-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'row_gap',
			array(
				'label'      => esc_html__( 'Row gap', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vw', 'px' ),
				'range'      => array(
					'vw' => array( 'min' => 0, 'max' => 8, 'step' => 0.1 ),
					'px' => array( 'min' => 0, 'max' => 80, 'step' => 1 ),
				),
				'default'   => array( 'unit' => 'vw', 'size' => 2.5 ),
				'selectors' => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-row-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'column_gap',
			array(
				'label'      => esc_html__( 'Column gap', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vw', 'px' ),
				'range'      => array(
					'vw' => array( 'min' => 0, 'max' => 8, 'step' => 0.1 ),
					'px' => array( 'min' => 0, 'max' => 80, 'step' => 1 ),
				),
				'default'   => array( 'unit' => 'vw', 'size' => 3 ),
				'selectors' => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-column-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'image_radius',
			array(
				'label'      => esc_html__( 'Image radius', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 48, 'step' => 1 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 6 ),
				'selectors'  => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'final_width',
			array(
				'label'      => esc_html__( 'Final tile width', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vw' ),
				'range'      => array( 'vw' => array( 'min' => 100, 'max' => 135, 'step' => 1 ) ),
				'default'    => array( 'unit' => 'vw', 'size' => 110 ),
				'selectors'  => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-final-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'final_height',
			array(
				'label'      => esc_html__( 'Final tile height', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh' ),
				'range'      => array( 'vh' => array( 'min' => 100, 'max' => 135, 'step' => 1 ) ),
				'default'    => array( 'unit' => 'vh', 'size' => 110 ),
				'selectors'  => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-final-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'final_darkness',
			array(
				'label'      => esc_html__( 'Final image darkness', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( '%' ),
				'range'      => array( '%' => array( 'min' => 0, 'max' => 80, 'step' => 1 ) ),
				'default'    => array( 'unit' => '%', 'size' => 35 ),
			)
		);

		$this->add_responsive_control(
			'entry_space',
			array(
				'label'      => esc_html__( 'Space before', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh' ),
				'range'      => array( 'vh' => array( 'min' => 0, 'max' => 100, 'step' => 1 ) ),
				'default'    => array( 'unit' => 'vh', 'size' => 40 ),
				'selectors'  => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-entry-space: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'exit_space',
			array(
				'label'      => esc_html__( 'Space after', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh' ),
				'range'      => array( 'vh' => array( 'min' => 0, 'max' => 100, 'step' => 1 ) ),
				'default'    => array( 'unit' => 'vh', 'size' => 40 ),
				'selectors'  => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-exit-space: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'full_bleed',
			array(
				'label'        => esc_html__( 'Break out to full viewport width', 'codex-grid-zoom-gallery' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'codex-grid-zoom-gallery' ),
				'label_off'    => esc_html__( 'No', 'codex-grid-zoom-gallery' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();
	}

	private function register_caption_controls() {
		$this->start_controls_section(
			'caption_style_section',
			array(
				'label' => esc_html__( 'Caption', 'codex-grid-zoom-gallery' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'caption_color',
			array(
				'label'     => esc_html__( 'Text color', 'codex-grid-zoom-gallery' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .cgzg-caption' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'caption_typography',
				'selector' => '{{WRAPPER}} .cgzg-caption',
			)
		);

		$this->add_responsive_control(
			'caption_width',
			array(
				'label'      => esc_html__( 'Maximum width', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vw', 'px' ),
				'range'      => array(
					'vw' => array( 'min' => 30, 'max' => 94, 'step' => 1 ),
					'px' => array( 'min' => 280, 'max' => 1300, 'step' => 10 ),
				),
				'default'         => array( 'unit' => 'vw', 'size' => 60 ),
				'tablet_default'  => array( 'unit' => 'vw', 'size' => 76 ),
				'mobile_default'  => array( 'unit' => 'vw', 'size' => 88 ),
				'selectors'       => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-caption-width: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'caption_left',
			array(
				'label'      => esc_html__( 'Left offset', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vw', 'px' ),
				'range'      => array(
					'vw' => array( 'min' => 0, 'max' => 30, 'step' => 1 ),
					'px' => array( 'min' => 0, 'max' => 300, 'step' => 5 ),
				),
				'default'         => array( 'unit' => 'vw', 'size' => 10 ),
				'tablet_default'  => array( 'unit' => 'vw', 'size' => 8 ),
				'mobile_default'  => array( 'unit' => 'vw', 'size' => 6 ),
				'selectors'       => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-caption-left: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'caption_bottom',
			array(
				'label'      => esc_html__( 'Bottom offset', 'codex-grid-zoom-gallery' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh', 'px' ),
				'range'      => array(
					'vh' => array( 'min' => 0, 'max' => 30, 'step' => 1 ),
					'px' => array( 'min' => 0, 'max' => 300, 'step' => 5 ),
				),
				'default'         => array( 'unit' => 'vh', 'size' => 10 ),
				'tablet_default'  => array( 'unit' => 'vh', 'size' => 9 ),
				'mobile_default'  => array( 'unit' => 'vh', 'size' => 6 ),
				'selectors'       => array( '{{WRAPPER}} .cgzg-widget' => '--cgzg-caption-bottom: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'caption_alignment',
			array(
				'label'   => esc_html__( 'Alignment', 'codex-grid-zoom-gallery' ),
				'type'    => Controls_Manager::CHOOSE,
				'options' => array(
					'left'   => array( 'title' => esc_html__( 'Left', 'codex-grid-zoom-gallery' ), 'icon' => 'eicon-text-align-left' ),
					'center' => array( 'title' => esc_html__( 'Center', 'codex-grid-zoom-gallery' ), 'icon' => 'eicon-text-align-center' ),
					'right'  => array( 'title' => esc_html__( 'Right', 'codex-grid-zoom-gallery' ), 'icon' => 'eicon-text-align-right' ),
				),
				'default'   => 'left',
				'selectors' => array( '{{WRAPPER}} .cgzg-caption' => 'text-align: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$items    = ! empty( $settings['items'] ) && is_array( $settings['items'] ) ? array_slice( array_values( $settings['items'] ), 0, 9 ) : array();

		if ( empty( $items ) ) {
			return;
		}

		$source_featured = max( 0, min( count( $items ) - 1, absint( $settings['featured_index'] ) - 1 ) );
		$center_index    = count( $items ) >= 5 ? 4 : $source_featured;

		if ( $source_featured !== $center_index ) {
			$temp                     = $items[ $center_index ];
			$items[ $center_index ]   = $items[ $source_featured ];
			$items[ $source_featured ] = $temp;
		}

		$distance   = isset( $settings['scroll_distance']['size'] ) ? absint( $settings['scroll_distance']['size'] ) : 300;
		$zoom       = isset( $settings['image_zoom'] ) ? (float) $settings['image_zoom'] : 2;
		$continuity = isset( $settings['scroll_continuity'] ) ? (float) $settings['scroll_continuity'] : 0.18;
		$darkness   = isset( $settings['final_darkness']['size'] ) ? (float) $settings['final_darkness']['size'] : 35;
		$brightness = max( 0.2, min( 1, 1 - ( $darkness / 100 ) ) );

		$data = array(
			'scrollDistance' => max( 100, min( 600, $distance ) ),
			'continuity'     => max( 0.05, min( 0.5, $continuity ) ),
			'imageZoom'      => max( 1, min( 3, $zoom ) ),
			'mobileBehavior' => 'animate' === $settings['mobile_behavior'] ? 'animate' : 'static',
		);

		$classes = array( 'cgzg-widget' );
		if ( 'yes' === $settings['full_bleed'] ) {
			$classes[] = 'cgzg-widget--fullbleed';
		}

		$this->add_render_attribute( 'root', 'class', $classes );
		$this->add_render_attribute( 'root', 'data-cgzg-settings', wp_json_encode( $data ) );
		$this->add_render_attribute( 'root', 'style', '--cgzg-final-brightness:' . esc_attr( (string) $brightness ) . ';--cgzg-image-zoom:' . esc_attr( (string) $zoom ) . ';--cgzg-section-vh:' . esc_attr( (string) ( 110 + $data['scrollDistance'] ) ) . ';' );
		$this->add_render_attribute( 'stage', 'class', 'cgzg-stage' );
		$this->add_render_attribute( 'stage', 'role', 'region' );
		$this->add_render_attribute( 'stage', 'aria-label', $settings['aria_label'] );
		?>
		<div <?php echo $this->get_render_attribute_string( 'root' ); ?>>
			<section <?php echo $this->get_render_attribute_string( 'stage' ); ?>>
				<div class="cgzg-gallery">
					<?php foreach ( $items as $index => $item ) :
						$image_url = ! empty( $item['image']['url'] ) ? $item['image']['url'] : '';
						$image_id  = ! empty( $item['image']['id'] ) ? absint( $item['image']['id'] ) : 0;
						$alt       = isset( $item['alt'] ) ? $item['alt'] : '';
						$position  = ! empty( $item['position'] ) ? $item['position'] : 'center center';
						$is_featured = $index === $center_index;
						?>
						<figure class="cgzg-item<?php echo $is_featured ? ' cgzg-item--featured' : ''; ?>">
							<?php
							$image_attributes = array(
								'class'     => 'cgzg-image',
								'alt'       => $alt,
								'decoding'  => 'async',
								'draggable' => 'false',
								'loading'   => $is_featured ? 'eager' : 'lazy',
								'style'     => 'object-position:' . esc_attr( $position ) . ';',
							);

							if ( $is_featured ) {
								$image_attributes['fetchpriority'] = 'high';
							}

							if ( $image_id ) {
								echo wp_get_attachment_image( $image_id, 'full', false, $image_attributes );
							} elseif ( $image_url ) {
								printf(
									'<img src="%1$s" class="cgzg-image" alt="%2$s" decoding="async" draggable="false" loading="%3$s" style="object-position:%4$s;"%5$s>',
									esc_url( $image_url ),
									esc_attr( $alt ),
									$is_featured ? 'eager' : 'lazy',
									esc_attr( $position ),
									$is_featured ? ' fetchpriority="high"' : ''
								);
							}
							?>
						</figure>
					<?php endforeach; ?>

					<?php if ( ! empty( $settings['caption'] ) ) : ?>
						<div class="cgzg-caption"><p><?php echo esc_html( $settings['caption'] ); ?></p></div>
					<?php endif; ?>
				</div>
			</section>
		</div>
		<?php
	}
}
