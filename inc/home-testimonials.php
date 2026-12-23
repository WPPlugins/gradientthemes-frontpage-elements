<?php
/**
 * Gradient Front Page Elements - Home section: Testimonials.
 * Customizer controls (Home Sections panel, below Our Team), JSON testimonials repeater,
 * selective refresh, assets, optional Review JSON-LD schema and front-end renderer.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GRADIENTTHEMES_FPE_TESTI_MAX' ) ) {
	define( 'GRADIENTTHEMES_FPE_TESTI_MAX', 12 );
}

/**
 * Defaults (stored as "tb_hs_testi_{key}").
 *
 * @return array
 */
function gradientthemes_fpe_testi_defaults() {
	static $d = null;
	if ( null !== $d ) {
		return $d;
	}
	$d = array(
		'enable'          => true,
		'title'           => __( 'What Our Customers Say', 'gradientthemes-frontpage-elements' ),
		'subtitle'        => __( 'Real stories from shoppers who welcomed Horizon Store into their homes.', 'gradientthemes-frontpage-elements' ),
		'layout'          => 'slider-3',
		'per_view'        => '3',
		'show_stars'      => true,
		'show_photo'      => true,
		'show_quote'      => true,
		'show_verified'   => true,
		'schema_enable'   => false,
		'autoplay'        => true,
		'speed'           => 5000,
		'pause_hover'     => true,
		'arrows'          => true,
		'dots'            => true,
		'loop'            => true,
		'bg_image'        => 0,
		'overlay_color'   => '#243026',
		'overlay_opacity' => 45,
		'bg_color'        => '',
		'card_bg'         => '',
		'card_border'     => '',
		'quote_color'     => '',
		'name_color'      => '',
		'role_color'      => '',
		'star_color'      => '',
		'icon_color'      => '',
		'nav_color'       => '',
		'padding_top'     => 36,
		'padding_bottom'  => 36,
	);
	return $d;
}

/**
 * Pre-filled default testimonials.
 *
 * @return array
 */
function gradientthemes_fpe_testi_default_items() {
	return array(
		array(
			'photo'    => 0,
			'name'     => 'Elena Vance',
			'role'     => __( 'Portland, OR', 'gradientthemes-frontpage-elements' ),
			'rating'   => 5,
			'text'     => __( 'My Monstera arrived in spotless condition without a single piece of plastic in the box. The care card made setup effortless!', 'gradientthemes-frontpage-elements' ),
			'product'  => __( 'Monstera Deliciosa', 'gradientthemes-frontpage-elements' ),
			'date'     => '2026-10-14',
			'verified' => true,
			'visible'  => true,
		),
		array(
			'photo'    => 0,
			'name'     => 'Marcus Chen',
			'role'     => __( 'Seattle, WA', 'gradientthemes-frontpage-elements' ),
			'rating'   => 5,
			'text'     => __( 'Hands down the healthiest online plant order I have ever received. The terracotta planter has such a warm, handcrafted feel.', 'gradientthemes-frontpage-elements' ),
			'product'  => __( 'Artisan Terracotta Planter', 'gradientthemes-frontpage-elements' ),
			'date'     => '2026-09-28',
			'verified' => true,
			'visible'  => true,
		),
		array(
			'photo'    => 0,
			'name'     => 'Sofia Alvarez',
			'role'     => __( 'Austin, TX', 'gradientthemes-frontpage-elements' ),
			'rating'   => 5,
			'text'     => __( 'I had questions about low-light corners in my apartment and their team recommended the perfect fern. It is thriving weeks later.', 'gradientthemes-frontpage-elements' ),
			'product'  => __( 'Boston Fern', 'gradientthemes-frontpage-elements' ),
			'date'     => '2026-11-02',
			'verified' => true,
			'visible'  => true,
		),
		array(
			'photo'    => 0,
			'name'     => 'Daniel Brooks',
			'role'     => __( 'Denver, CO', 'gradientthemes-frontpage-elements' ),
			'rating'   => 5,
			'text'     => __( 'Fast carbon-neutral shipping, compostable wrap, and great quality right out of the box. Horizon Store is my go-to gift shop now.', 'gradientthemes-frontpage-elements' ),
			'product'  => __( 'Olive Tree Sapling', 'gradientthemes-frontpage-elements' ),
			'date'     => '2026-10-22',
			'verified' => true,
			'visible'  => true,
		),
	);
}

/**
 * Get a testimonial theme mod with its default.
 *
 * @param string $key Key without prefix.
 * @return mixed
 */
function gradientthemes_fpe_testi( $key ) {
	$d = gradientthemes_fpe_testi_defaults();
	return get_theme_mod( 'tb_hs_testi_' . $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

/**
 * Decode and sanitize every field of the testimonials repeater.
 *
 * @param mixed $raw JSON string or array.
 * @return array
 */
function gradientthemes_fpe_testi_decode_items( $raw ) {
	$data = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	if ( ! is_array( $data ) ) {
		return array();
	}
	$out = array();
	foreach ( $data as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$rating = isset( $row['rating'] ) ? absint( $row['rating'] ) : 5;
		$rating = max( 1, min( 5, $rating ? $rating : 5 ) );
		$out[]  = array(
			'photo'    => isset( $row['photo'] ) ? absint( $row['photo'] ) : 0,
			'name'     => isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '',
			'role'     => isset( $row['role'] ) ? sanitize_text_field( $row['role'] ) : '',
			'rating'   => $rating,
			'text'     => isset( $row['text'] ) ? wp_kses_post( $row['text'] ) : '',
			'product'  => isset( $row['product'] ) ? sanitize_text_field( $row['product'] ) : '',
			'date'     => isset( $row['date'] ) ? sanitize_text_field( $row['date'] ) : '',
			'verified' => ! isset( $row['verified'] ) || ! empty( $row['verified'] ),
			'visible'  => ! isset( $row['visible'] ) || ! empty( $row['visible'] ),
		);
		if ( count( $out ) >= GRADIENTTHEMES_FPE_TESTI_MAX ) {
			break;
		}
	}
	return $out;
}

/**
 * Sanitize callback for the repeater setting.
 *
 * @param mixed $value Raw JSON.
 * @return string
 */
function gradientthemes_fpe_testi_sanitize_items( $value ) {
	return wp_json_encode( gradientthemes_fpe_testi_decode_items( $value ) );
}

/**
 * Default repeater JSON string.
 *
 * @return string
 */
function gradientthemes_fpe_testi_default_items_json() {
	return gradientthemes_fpe_testi_sanitize_items( gradientthemes_fpe_testi_default_items() );
}

/**
 * Visible testimonials with a name and review text.
 *
 * @return array
 */
function gradientthemes_fpe_testi_items() {
	$items = gradientthemes_fpe_testi_decode_items( get_theme_mod( 'tb_hs_testi_items', gradientthemes_fpe_testi_default_items_json() ) );
	return array_values(
		array_filter(
			$items,
			function ( $it ) {
				return $it['visible'] && '' !== $it['name'] && '' !== trim( wp_strip_all_tags( $it['text'] ) );
			}
		)
	);
}

/**
 * Sanitize padding (0-150).
 *
 * @param mixed $v Value.
 * @return int
 */
function gradientthemes_fpe_testi_sanitize_padding( $v ) {
	return max( 0, min( 150, absint( $v ) ) );
}

/**
 * Sanitize opacity (0-95).
 *
 * @param mixed $v Value.
 * @return int
 */
function gradientthemes_fpe_testi_sanitize_opacity( $v ) {
	return max( 0, min( 95, absint( $v ) ) );
}

/**
 * Sanitize autoplay speed (1000-20000 ms).
 *
 * @param mixed $v Value.
 * @return int
 */
function gradientthemes_fpe_testi_sanitize_speed( $v ) {
	return max( 1000, min( 20000, absint( $v ) ) );
}

/**
 * Define the testimonials repeater Customizer control.
 */
function gradientthemes_fpe_testi_define_control() {
	if ( class_exists( 'Gradientthemes_FPE_Testimonials_Repeater_Control' ) ) {
		return;
	}

	/**
	 * Testimonials repeater control.
	 */
	class Gradientthemes_FPE_Testimonials_Repeater_Control extends WP_Customize_Control { // phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound

		/**
		 * Control type.
		 *
		 * @var string
		 */
		public $type = 'tb_testi_repeater';

		/**
		 * Enqueue repeater scripts.
		 */
		public function enqueue() {
			wp_enqueue_media();
			wp_enqueue_script(
				'gradientthemes-frontpage-elements-testi-repeater',
				GRADIENTTHEMES_FPE_URI . 'assets/js/customizer-testimonials-repeater.js',
				array( 'customize-controls', 'media-views' ),
				filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/js/customizer-testimonials-repeater.js' ),
				true
			);
			wp_localize_script(
				'gradientthemes-frontpage-elements-testi-repeater',
				'tbTestiRepeater',
				array(
					'max'  => GRADIENTTHEMES_FPE_TESTI_MAX,
					'l10n' => array(
						'photo'     => __( 'Customer photo (optional; falls back to initials)', 'gradientthemes-frontpage-elements' ),
						'select'    => __( 'Select photo', 'gradientthemes-frontpage-elements' ),
						'change'    => __( 'Change', 'gradientthemes-frontpage-elements' ),
						'removeImg' => __( 'Remove photo', 'gradientthemes-frontpage-elements' ),
						'name'      => __( 'Customer name', 'gradientthemes-frontpage-elements' ),
						'role'      => __( 'Role or location (optional)', 'gradientthemes-frontpage-elements' ),
						'rating'    => __( 'Star rating (1–5)', 'gradientthemes-frontpage-elements' ),
						'text'      => __( 'Review text (basic HTML allowed, recommended under 280 chars)', 'gradientthemes-frontpage-elements' ),
						'product'   => __( 'Product reviewed (optional)', 'gradientthemes-frontpage-elements' ),
						'date'      => __( 'Date (optional, e.g. 2026-10-14)', 'gradientthemes-frontpage-elements' ),
						'verified'  => __( 'Verified buyer badge', 'gradientthemes-frontpage-elements' ),
						'visible'   => __( 'Show this review', 'gradientthemes-frontpage-elements' ),
						'remove'    => __( 'Remove', 'gradientthemes-frontpage-elements' ),
						'up'        => __( 'Move up', 'gradientthemes-frontpage-elements' ),
						'down'      => __( 'Move down', 'gradientthemes-frontpage-elements' ),
						'untitled'  => __( '(new customer)', 'gradientthemes-frontpage-elements' ),
						'max'       => __( 'Maximum number of testimonials reached.', 'gradientthemes-frontpage-elements' ),
					),
				)
			);
		}

		/**
		 * Render control HTML.
		 */
		public function render_content() {
			?>
			<?php if ( $this->label ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<div class="tb-testi-repeater">
				<input type="hidden" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
				<div class="tb-testi-repeater__list"></div>
				<button type="button" class="button tb-testi-repeater__add"><?php echo esc_html__( '+ Add Testimonial', 'gradientthemes-frontpage-elements' ); ?></button>
			</div>
			<style>
				.tb-testi-repeater__item{border:1px solid #dcdcde;background:#fff;margin:0 0 8px;border-radius:4px}
				.tb-testi-repeater__item.is-hidden .tb-testi-repeater__title{opacity:.55}
				.tb-testi-repeater__head{display:flex;align-items:center;gap:4px;padding:8px 10px;cursor:pointer;background:#f6f7f7;border-radius:4px}
				.tb-testi-repeater__title{flex:1;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
				.tb-testi-repeater__stars{color:#c66d51;font-size:11px;margin-right:4px}
				.tb-testi-repeater__head .button-link{padding:0 4px;text-decoration:none}
				.tb-testi-repeater__body{padding:10px;display:none}
				.tb-testi-repeater__item.is-open .tb-testi-repeater__body{display:block}
				.tb-testi-repeater__body label{display:block;margin:0 0 4px;font-weight:600}
				.tb-testi-repeater__body input[type=text],.tb-testi-repeater__body select,.tb-testi-repeater__body textarea{width:100%;margin-bottom:10px}
				.tb-testi-repeater__body textarea{min-height:80px}
				.tb-testi-repeater__body .tb-check{display:flex;gap:6px;align-items:center;font-weight:400;margin-bottom:8px}
				.tb-testi-repeater__photo{display:flex;align-items:center;gap:8px;margin-bottom:10px}
				.tb-testi-repeater__photo img{width:48px;height:48px;object-fit:cover;border-radius:50%;background:#f0f0f1}
				.tb-testi-repeater__remove{color:#b32d2e!important}
			</style>
			<?php
		}
	}
}

/**
 * All Testimonials setting IDs (for selective refresh).
 *
 * @return array
 */
function gradientthemes_fpe_testi_setting_ids() {
	$ids = array( 'tb_hs_testi_items' );
	foreach ( array_keys( gradientthemes_fpe_testi_defaults() ) as $key ) {
		$ids[] = 'tb_hs_testi_' . $key;
	}
	return $ids;
}

/**
 * Register the Testimonials section in the Home Sections panel.
 *
 * @param WP_Customize_Manager $wpc Customizer.
 */
function gradientthemes_fpe_testi_customize_register( $wpc ) {
	$s        = 'tb_hs_testi';
	$defaults = gradientthemes_fpe_testi_defaults();

	$wpc->add_section(
		$s,
		array(
			'title'    => esc_html__( 'Testimonials', 'gradientthemes-frontpage-elements' ),
			'panel'    => 'tb_home_sections',
			'priority' => 97, // Below Our Team (95) and above Blog (100).
		)
	);

	$is_slider = function () {
		return in_array( gradientthemes_fpe_testi( 'layout' ), array( 'slider-1', 'slider-3' ), true );
	};
	$is_multi_cards = function () {
		return in_array( gradientthemes_fpe_testi( 'layout' ), array( 'slider-3', 'grid' ), true );
	};
	$has_bg_image = function () {
		return (bool) absint( gradientthemes_fpe_testi( 'bg_image' ) );
	};

	$add = function ( $key, $sanitize, $control ) use ( $wpc, $s, $defaults ) {
		$id = 'tb_hs_testi_' . $key;
		$wpc->add_setting(
			$id,
			array(
				'default'           => isset( $defaults[ $key ] ) ? $defaults[ $key ] : '',
				'sanitize_callback' => $sanitize,
				'transport'         => 'postMessage',
			)
		);
		if ( is_object( $control ) ) {
			$wpc->add_control( $control );
			return;
		}
		$control['section'] = $s;
		$wpc->add_control( $id, $control );
	};

	$add( 'title', 'sanitize_text_field', array( 'type' => 'text', 'label' => __( 'Section Title', 'gradientthemes-frontpage-elements' ) ) );
	$add( 'subtitle', 'sanitize_text_field', array( 'type' => 'text', 'label' => __( 'Section Subtitle', 'gradientthemes-frontpage-elements' ) ) );
	$add(
		'layout',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'    => 'select',
			'label'   => __( 'Layout', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'slider-1' => __( 'Slider with one review', 'gradientthemes-frontpage-elements' ),
				'slider-3' => __( 'Slider (multiple cards)', 'gradientthemes-frontpage-elements' ),
				'grid'     => __( 'Static grid', 'gradientthemes-frontpage-elements' ),
				'featured' => __( 'Featured quote with side avatars', 'gradientthemes-frontpage-elements' ),
			),
		)
	);
	$add(
		'per_view',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'            => 'select',
			'label'           => __( 'Cards Per View on Desktop', 'gradientthemes-frontpage-elements' ),
			'choices'         => array(
				'1' => '1',
				'2' => '2',
				'3' => '3',
				'4' => '4',
			),
			'active_callback' => $is_multi_cards,
		)
	);
	$add( 'show_stars', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Show Star Rating', 'gradientthemes-frontpage-elements' ) ) );
	$add( 'show_photo', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Show Customer Photo / Initials', 'gradientthemes-frontpage-elements' ) ) );
	$add( 'show_quote', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Show Quote Icon', 'gradientthemes-frontpage-elements' ) ) );
	$add( 'show_verified', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Show "Verified Buyer" Badge', 'gradientthemes-frontpage-elements' ) ) );
	$add(
		'schema_enable',
		'gradientthemes_fpe_sanitize_checkbox',
		array(
			'type'        => 'checkbox',
			'label'       => __( 'Output Review schema.org JSON-LD', 'gradientthemes-frontpage-elements' ),
			'description' => __( 'Enable only when the testimonials below are real customer reviews.', 'gradientthemes-frontpage-elements' ),
		)
	);

	// Slider options.
	$add( 'autoplay', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Slider: Autoplay', 'gradientthemes-frontpage-elements' ), 'active_callback' => $is_slider ) );
	$add(
		'speed',
		'gradientthemes_fpe_testi_sanitize_speed',
		array(
			'type'            => 'number',
			'label'           => __( 'Slider: Autoplay Speed (ms)', 'gradientthemes-frontpage-elements' ),
			'input_attrs'     => array(
				'min'  => 1000,
				'max'  => 20000,
				'step' => 500,
			),
			'active_callback' => $is_slider,
		)
	);
	$add( 'pause_hover', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Slider: Pause on Hover / Focus', 'gradientthemes-frontpage-elements' ), 'active_callback' => $is_slider ) );
	$add( 'arrows', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Slider: Show Arrows', 'gradientthemes-frontpage-elements' ), 'active_callback' => $is_slider ) );
	$add( 'dots', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Slider: Show Dots', 'gradientthemes-frontpage-elements' ), 'active_callback' => $is_slider ) );
	$add( 'loop', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Slider: Loop', 'gradientthemes-frontpage-elements' ), 'active_callback' => $is_slider ) );

	// Repeater.
	gradientthemes_fpe_testi_define_control();
	$wpc->add_setting(
		'tb_hs_testi_items',
		array(
			'default'           => gradientthemes_fpe_testi_default_items_json(),
			'sanitize_callback' => 'gradientthemes_fpe_testi_sanitize_items',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		new Gradientthemes_FPE_Testimonials_Repeater_Control(
			$wpc,
			'tb_hs_testi_items',
			array(
				'section'     => $s,
				'label'       => __( 'Customer Testimonials', 'gradientthemes-frontpage-elements' ),
				/* translators: %d: max items */
				'description' => sprintf( __( 'Up to %d reviews. Click a customer to edit; use the arrows to reorder.', 'gradientthemes-frontpage-elements' ), GRADIENTTHEMES_FPE_TESTI_MAX ),
			)
		)
	);

	// Optional background image + overlay.
	$wpc->add_setting(
		'tb_hs_testi_bg_image',
		array(
			'default'           => isset( $defaults['bg_image'] ) ? $defaults['bg_image'] : 0,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		new WP_Customize_Media_Control(
			$wpc,
			'tb_hs_testi_bg_image',
			array(
				'section'   => $s,
				'label'     => __( 'Background Image (optional)', 'gradientthemes-frontpage-elements' ),
				'mime_type' => 'image',
			)
		)
	);
	$wpc->add_setting(
		'tb_hs_testi_overlay_color',
		array(
			'default'           => isset( $defaults['overlay_color'] ) ? $defaults['overlay_color'] : '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		new WP_Customize_Color_Control(
			$wpc,
			'tb_hs_testi_overlay_color',
			array(
				'section'         => $s,
				'label'           => __( 'Background Overlay Color', 'gradientthemes-frontpage-elements' ),
				'active_callback' => $has_bg_image,
			)
		)
	);
	$add(
		'overlay_opacity',
		'gradientthemes_fpe_testi_sanitize_opacity',
		array(
			'type'            => 'range',
			'label'           => __( 'Background Overlay Opacity (%)', 'gradientthemes-frontpage-elements' ),
			'input_attrs'     => array(
				'min'  => 0,
				'max'  => 95,
				'step' => 5,
			),
			'active_callback' => $has_bg_image,
		)
	);

	// Colors.
	$colors = array(
		'bg_color'    => __( 'Section Background', 'gradientthemes-frontpage-elements' ),
		'card_bg'     => __( 'Card Background', 'gradientthemes-frontpage-elements' ),
		'card_border' => __( 'Card Border', 'gradientthemes-frontpage-elements' ),
		'quote_color' => __( 'Quote Text', 'gradientthemes-frontpage-elements' ),
		'name_color'  => __( 'Customer Name', 'gradientthemes-frontpage-elements' ),
		'role_color'  => __( 'Role / Location', 'gradientthemes-frontpage-elements' ),
		'star_color'  => __( 'Star Color', 'gradientthemes-frontpage-elements' ),
		'icon_color'  => __( 'Quote Icon', 'gradientthemes-frontpage-elements' ),
		'nav_color'   => __( 'Arrows & Dots', 'gradientthemes-frontpage-elements' ),
	);
	foreach ( $colors as $key => $label ) {
		$id = 'tb_hs_testi_' . $key;
		$wpc->add_setting(
			$id,
			array(
				'default'           => isset( $defaults[ $key ] ) ? $defaults[ $key ] : '',
				'sanitize_callback' => 'sanitize_hex_color',
				'transport'         => 'postMessage',
			)
		);
		$wpc->add_control(
			new WP_Customize_Color_Control(
				$wpc,
				$id,
				array(
					'section'     => $s,
					'label'       => $label,
					'description' => 'bg_color' === $key ? __( 'Leave colors empty to use the theme defaults.', 'gradientthemes-frontpage-elements' ) : '',
				)
			)
		);
	}

	// Spacing.
	foreach ( array(
		'padding_top'    => __( 'Padding Top (px)', 'gradientthemes-frontpage-elements' ),
		'padding_bottom' => __( 'Padding Bottom (px)', 'gradientthemes-frontpage-elements' ),
	) as $key => $label ) {
		$add(
			$key,
			'gradientthemes_fpe_testi_sanitize_padding',
			array(
				'type'        => 'range',
				'label'       => $label,
				'input_attrs' => array(
					'min'  => 0,
					'max'  => 150,
					'step' => 1,
				),
			)
		);
	}

	if ( isset( $wpc->selective_refresh ) ) {
		$wpc->selective_refresh->add_partial(
			'tb_home_testimonials_render',
			array(
				'selector'            => '#tb-testimonials-partial',
				'settings'            => gradientthemes_fpe_testi_setting_ids(),
				'container_inclusive' => false,
				'render_callback'     => 'gradientthemes_fpe_testi_render',
				'fallback_refresh'    => true,
			)
		);
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_testi_customize_register', 25 );

/**
 * Enqueue front-end assets on the front page only.
 */
function gradientthemes_fpe_testi_assets() {
	if ( ! gradientthemes_fpe_is_home_sections_page() || ( ! gradientthemes_fpe_is_section_enabled( 'testimonials' ) && ! is_customize_preview() ) ) {
		return;
	}
	wp_enqueue_style(
		'gradientthemes-frontpage-elements-home-testimonials',
		GRADIENTTHEMES_FPE_URI . 'assets/css/home-testimonials.css',
		gradientthemes_fpe_style_deps(),
		filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/css/home-testimonials.css' )
	);
	wp_enqueue_script(
		'gradientthemes-frontpage-elements-home-testimonials',
		GRADIENTTHEMES_FPE_URI . 'assets/js/home-testimonials.js',
		array(),
		filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/js/home-testimonials.js' ),
		true
	);
	wp_localize_script(
		'gradientthemes-frontpage-elements-home-testimonials',
		'tbTestiParams',
		array(
			/* translators: %d: slide number */
			'goTo' => __( 'Go to testimonial slide %d', 'gradientthemes-frontpage-elements' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'gradientthemes_fpe_testi_assets', 26 );

/**
 * Avatar (photo with width/height/lazy/alt, or initials fallback).
 *
 * @param array $item Testimonial item.
 * @return string HTML.
 */
function gradientthemes_fpe_testi_avatar( $item ) {
	if ( ! empty( $item['photo'] ) ) {
		$img = wp_get_attachment_image(
			$item['photo'],
			'thumbnail',
			false,
			array(
				'class'    => 'tb-testi__img',
				'alt'      => $item['name'],
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
		if ( $img ) {
			return '<span class="tb-testi__avatar">' . $img . '</span>';
		}
	}
	$initials = '';
	foreach ( array_slice( preg_split( '/\s+/', trim( $item['name'] ) ), 0, 2 ) as $part ) {
		$initials .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1 ) : substr( $part, 0, 1 );
	}
	return '<span class="tb-testi__avatar tb-testi__avatar--initials" role="img" aria-label="' . esc_attr( $item['name'] ) . '">' . esc_html( strtoupper( $initials ) ) . '</span>';
}

/**
 * Accessible star rating ("Rated X out of 5").
 *
 * @param int $rating 1..5.
 * @return string HTML.
 */
function gradientthemes_fpe_testi_stars( $rating ) {
	$rating = max( 1, min( 5, absint( $rating ) ) );
	/* translators: %d: star rating out of 5 */
	$label = sprintf( __( 'Rated %d out of 5', 'gradientthemes-frontpage-elements' ), $rating );
	$stars = str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating );
	return '<div class="tb-testi__stars" role="img" aria-label="' . esc_attr( $label ) . '"><span aria-hidden="true">' . esc_html( $stars ) . '</span><span class="screen-reader-text">' . esc_html( $label ) . '</span></div>';
}

/**
 * Quote SVG icon.
 *
 * @return string
 */
function gradientthemes_fpe_testi_quote_icon() {
	return '<svg class="tb-testi__quote-icon" width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M10 7H6a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h2v2a2 2 0 0 1-2 2H5a1 1 0 0 0 0 2h1a4 4 0 0 0 4-4V7zm10 0h-4a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h2v2a2 2 0 0 1-2 2h-1a1 1 0 0 0 0 2h1a4 4 0 0 0 4-4V7z"/></svg>';
}

/**
 * Output Review schema.org JSON-LD when enabled.
 *
 * @param array $items Visible items.
 */
function gradientthemes_fpe_testi_schema( $items ) {
	if ( ! gradientthemes_fpe_testi( 'schema_enable' ) || empty( $items ) ) {
		return;
	}
	$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$reviews   = array();
	foreach ( $items as $it ) {
		$review = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'Review',
			'author'       => array(
				'@type' => 'Person',
				'name'  => $it['name'],
			),
			'reviewRating' => array(
				'@type'       => 'Rating',
				'ratingValue' => (int) $it['rating'],
				'bestRating'  => 5,
				'worstRating' => 1,
			),
			'reviewBody'   => wp_strip_all_tags( $it['text'] ),
			'itemReviewed' => array(
				'@type' => '' !== $it['product'] ? 'Product' : 'Organization',
				'name'  => '' !== $it['product'] ? $it['product'] : $site_name,
			),
		);
		if ( '' !== $it['date'] ) {
			$review['datePublished'] = $it['date'];
		}
		$reviews[] = $review;
	}
	wp_print_inline_script_tag(
		wp_json_encode( $reviews, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ),
		array( 'type' => 'application/ld+json' )
	);
}

/**
 * Render the section (also the selective refresh render callback).
 */
function gradientthemes_fpe_testi_render() {
	if ( gradientthemes_fpe_is_home_sections_page() && ! gradientthemes_fpe_is_section_enabled( 'testimonials' ) ) {
		return;
	}
	$items = gradientthemes_fpe_testi_items();
	if ( empty( $items ) ) {
		return;
	}
	gradientthemes_fpe_load_template( 'testimonials-section', array( 'items' => $items ) );
}
