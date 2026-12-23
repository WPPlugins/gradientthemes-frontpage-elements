<?php
/**
 * Gradient Front Page Elements - Home section: Services (store benefits).
 * Customizer controls, JSON repeater with icon picker (Dashicons / inline SVG / image),
 * selective refresh, conditional assets and renderer.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GRADIENTTHEMES_FPE_SVC_MAX' ) ) {
	define( 'GRADIENTTHEMES_FPE_SVC_MAX', 8 );
}

/**
 * Defaults (stored as "tb_hs_svc_{key}").
 *
 * @return array
 */
function gradientthemes_fpe_svc_defaults() {
	return array(
		'enable'           => true,
		'title'            => '',
		'subtitle'         => '',
		'show_heading'     => true,
		'layout'           => 'left',
		'columns'          => '4',
		'icon_style'       => 'circle',
		'icon_size'        => 26,
		'hover'            => 'lift',
		'container_radius' => 99,
		'bg_color'         => '',
		'container_bg'     => '',
		'icon_color'       => '',
		'icon_bg'          => '',
		'title_color'      => '',
		'text_color'       => '',
		'card_bg'          => '',
		'card_border'      => '',
		'divider_color'    => '',
		'padding_top'      => 36,
		'padding_bottom'   => 36,
	);
}

/**
 * Default services (pre-filled content).
 *
 * @return array
 */
function gradientthemes_fpe_svc_default_items() {
	return array(
		array(
			'icon_type' => 'font',
			'icon'      => 'dashicons-car',
			'title'     => __( 'Free Shipping', 'gradientthemes-frontpage-elements' ),
			'text'      => __( 'On orders over $50.', 'gradientthemes-frontpage-elements' ),
		),
		array(
			'icon_type' => 'font',
			'icon'      => 'dashicons-shield',
			'title'     => __( 'Official Warranty', 'gradientthemes-frontpage-elements' ),
			'text'      => __( '1-year manufacturer coverage.', 'gradientthemes-frontpage-elements' ),
		),
		array(
			'icon_type' => 'font',
			'icon'      => 'dashicons-lock',
			'title'     => __( 'Secure Payment', 'gradientthemes-frontpage-elements' ),
			'text'      => __( '100% protected checkout.', 'gradientthemes-frontpage-elements' ),
		),
		array(
			'icon_type' => 'font',
			'icon'      => 'dashicons-update',
			'title'     => __( '30-Day Returns', 'gradientthemes-frontpage-elements' ),
			'text'      => __( 'Easy hassle-free returns.', 'gradientthemes-frontpage-elements' ),
		),
	);
}

/**
 * Curated Dashicons for the picker.
 *
 * @return array
 */
function gradientthemes_fpe_svc_dashicons() {
	return array(
		'dashicons-car', 'dashicons-airplane', 'dashicons-location', 'dashicons-location-alt', 'dashicons-store', 'dashicons-cart',
		'dashicons-products', 'dashicons-archive', 'dashicons-portfolio', 'dashicons-palmtree', 'dashicons-carrot', 'dashicons-admin-site-alt3',
		'dashicons-lock', 'dashicons-shield', 'dashicons-shield-alt', 'dashicons-privacy', 'dashicons-yes-alt', 'dashicons-saved',
		'dashicons-update', 'dashicons-backup', 'dashicons-undo', 'dashicons-money-alt', 'dashicons-bank', 'dashicons-tag',
		'dashicons-awards', 'dashicons-star-filled', 'dashicons-heart', 'dashicons-thumbs-up', 'dashicons-smiley', 'dashicons-groups',
		'dashicons-phone', 'dashicons-email-alt', 'dashicons-format-chat', 'dashicons-sos', 'dashicons-clock', 'dashicons-calendar-alt',
		'dashicons-admin-home', 'dashicons-building', 'dashicons-lightbulb', 'dashicons-admin-generic', 'dashicons-admin-tools', 'dashicons-hammer',
		'dashicons-performance', 'dashicons-chart-line', 'dashicons-megaphone', 'dashicons-flag', 'dashicons-gift', 'dashicons-coffee',
		'dashicons-food', 'dashicons-beer', 'dashicons-pets', 'dashicons-universal-access', 'dashicons-visibility', 'dashicons-camera',
		'dashicons-art', 'dashicons-admin-appearance', 'dashicons-microphone', 'dashicons-download', 'dashicons-cloud', 'dashicons-sun',
	);
}

/**
 * Allowed inline SVG markup.
 *
 * @return array
 */
function gradientthemes_fpe_svc_svg_kses() {
	$common = array(
		'class'           => true,
		'fill'            => true,
		'fill-rule'       => true,
		'clip-rule'       => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'opacity'         => true,
		'transform'       => true,
	);
	return array(
		'svg'      => array_merge( $common, array( 'xmlns' => true, 'viewbox' => true, 'width' => true, 'height' => true, 'aria-hidden' => true, 'focusable' => true, 'role' => true ) ),
		'g'        => $common,
		'path'     => array_merge( $common, array( 'd' => true ) ),
		'circle'   => array_merge( $common, array( 'cx' => true, 'cy' => true, 'r' => true ) ),
		'ellipse'  => array_merge( $common, array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ) ),
		'rect'     => array_merge( $common, array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true ) ),
		'line'     => array_merge( $common, array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ) ),
		'polyline' => array_merge( $common, array( 'points' => true ) ),
		'polygon'  => array_merge( $common, array( 'points' => true ) ),
	);
}

/**
 * Sanitize inline SVG.
 *
 * @param string $svg Raw.
 * @return string
 */
function gradientthemes_fpe_svc_sanitize_svg( $svg ) {
	$svg = trim( (string) $svg );
	if ( '' === $svg || false === stripos( $svg, '<svg' ) ) {
		return '';
	}
	return trim( wp_kses( $svg, gradientthemes_fpe_svc_svg_kses() ) );
}

/**
 * Get a services theme mod with its default.
 *
 * @param string $key Key without prefix.
 * @return mixed
 */
function gradientthemes_fpe_svc( $key ) {
	$d = gradientthemes_fpe_svc_defaults();
	return get_theme_mod( 'tb_hs_svc_' . $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

/**
 * Decode + sanitize every field of the repeater.
 *
 * @param mixed $raw JSON or array.
 * @return array
 */
function gradientthemes_fpe_svc_decode_items( $raw ) {
	$data = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	if ( ! is_array( $data ) ) {
		return array();
	}
	$icons = gradientthemes_fpe_svc_dashicons();
	$out   = array();
	foreach ( $data as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$type  = isset( $row['icon_type'] ) && in_array( $row['icon_type'], array( 'font', 'svg', 'image' ), true ) ? $row['icon_type'] : 'font';
		$icon  = isset( $row['icon'] ) ? sanitize_html_class( $row['icon'] ) : '';
		$out[] = array(
			'icon_type' => $type,
			'icon'      => in_array( $icon, $icons, true ) || 0 === strpos( $icon, 'dashicons-' ) ? $icon : '',
			'svg'       => isset( $row['svg'] ) ? gradientthemes_fpe_svc_sanitize_svg( $row['svg'] ) : '',
			'image'     => isset( $row['image'] ) ? absint( $row['image'] ) : 0,
			'title'     => isset( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '',
			'text'      => isset( $row['text'] ) ? wp_kses_post( $row['text'] ) : '',
			'link'      => isset( $row['link'] ) ? esc_url_raw( $row['link'] ) : '',
			'new_tab'   => ! empty( $row['new_tab'] ),
			'visible'   => ! isset( $row['visible'] ) || ! empty( $row['visible'] ),
		);
		if ( count( $out ) >= GRADIENTTHEMES_FPE_SVC_MAX ) {
			break;
		}
	}
	return $out;
}

/**
 * Repeater sanitize callback.
 *
 * @param mixed $value Raw.
 * @return string
 */
function gradientthemes_fpe_svc_sanitize_items( $value ) {
	return wp_json_encode( gradientthemes_fpe_svc_decode_items( $value ) );
}

/**
 * Default repeater JSON.
 *
 * @return string
 */
function gradientthemes_fpe_svc_default_items_json() {
	return gradientthemes_fpe_svc_sanitize_items( gradientthemes_fpe_svc_default_items() );
}

/**
 * Visible items with a title.
 *
 * @return array
 */
function gradientthemes_fpe_svc_items() {
	$items = gradientthemes_fpe_svc_decode_items( get_theme_mod( 'tb_hs_svc_items', gradientthemes_fpe_svc_default_items_json() ) );
	return array_values(
		array_filter(
			$items,
			function ( $it ) {
				return $it['visible'] && '' !== $it['title'];
			}
		)
	);
}

/**
 * Range sanitizers.
 *
 * @param mixed $v Value.
 * @return int
 */
function gradientthemes_fpe_svc_sanitize_padding( $v ) {
	return max( 0, min( 150, absint( $v ) ) );
}

/**
 * Icon size 14-64.
 *
 * @param mixed $v Value.
 * @return int
 */
function gradientthemes_fpe_svc_sanitize_icon_size( $v ) {
	return max( 14, min( 64, absint( $v ) ) );
}

/**
 * Define the services repeater control.
 */
function gradientthemes_fpe_svc_define_control() {
	if ( class_exists( 'Gradientthemes_FPE_Services_Repeater_Control' ) ) {
		return;
	}

	/**
	 * Services repeater control.
	 */
	class Gradientthemes_FPE_Services_Repeater_Control extends WP_Customize_Control { // phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound

		/**
		 * Type.
		 *
		 * @var string
		 */
		public $type = 'tb_svc_repeater';

		/**
		 * Assets.
		 */
		public function enqueue() {
			wp_enqueue_media();
			wp_enqueue_style( 'dashicons' );
			wp_enqueue_script(
				'gradientthemes-frontpage-elements-svc-repeater',
				GRADIENTTHEMES_FPE_URI . 'assets/js/customizer-services-repeater.js',
				array( 'customize-controls', 'media-views' ),
				filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/js/customizer-services-repeater.js' ),
				true
			);
			wp_localize_script(
				'gradientthemes-frontpage-elements-svc-repeater',
				'tbSvcRepeater',
				array(
					'max'   => GRADIENTTHEMES_FPE_SVC_MAX,
					'icons' => gradientthemes_fpe_svc_dashicons(),
					'l10n'  => array(
						'iconType'  => __( 'Icon type', 'gradientthemes-frontpage-elements' ),
						'font'      => __( 'Font icon (Dashicons)', 'gradientthemes-frontpage-elements' ),
						'svg'       => __( 'SVG (inline code)', 'gradientthemes-frontpage-elements' ),
						'image'     => __( 'Image upload', 'gradientthemes-frontpage-elements' ),
						'pick'      => __( 'Choose an icon', 'gradientthemes-frontpage-elements' ),
						'search'    => __( 'Search icons…', 'gradientthemes-frontpage-elements' ),
						'svgCode'   => __( 'Paste SVG code', 'gradientthemes-frontpage-elements' ),
						'select'    => __( 'Select image', 'gradientthemes-frontpage-elements' ),
						'change'    => __( 'Change', 'gradientthemes-frontpage-elements' ),
						'removeImg' => __( 'Remove image', 'gradientthemes-frontpage-elements' ),
						'title'     => __( 'Title', 'gradientthemes-frontpage-elements' ),
						'text'      => __( 'Short description', 'gradientthemes-frontpage-elements' ),
						'link'      => __( 'Link (optional)', 'gradientthemes-frontpage-elements' ),
						'newTab'    => __( 'Open link in a new tab', 'gradientthemes-frontpage-elements' ),
						'visible'   => __( 'Show this item', 'gradientthemes-frontpage-elements' ),
						'remove'    => __( 'Remove', 'gradientthemes-frontpage-elements' ),
						'up'        => __( 'Move up', 'gradientthemes-frontpage-elements' ),
						'down'      => __( 'Move down', 'gradientthemes-frontpage-elements' ),
						'untitled'  => __( '(new service)', 'gradientthemes-frontpage-elements' ),
						'max'       => __( 'Maximum number of items reached.', 'gradientthemes-frontpage-elements' ),
					),
				)
			);
		}

		/**
		 * Markup.
		 */
		public function render_content() {
			?>
			<?php if ( $this->label ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<div class="tb-svc-repeater">
				<input type="hidden" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
				<div class="tb-svc-repeater__list"></div>
				<button type="button" class="button tb-svc-repeater__add"><?php echo esc_html__( '+ Add Service', 'gradientthemes-frontpage-elements' ); ?></button>
			</div>
			<style>
				.tb-svc-repeater__item{border:1px solid #dcdcde;background:#fff;margin:0 0 8px;border-radius:4px}
				.tb-svc-repeater__item.is-hidden .tb-svc-repeater__title{opacity:.55}
				.tb-svc-repeater__head{display:flex;align-items:center;gap:4px;padding:8px 10px;cursor:pointer;background:#f6f7f7;border-radius:4px}
				.tb-svc-repeater__head .dashicons{color:#50575e}
				.tb-svc-repeater__title{flex:1;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
				.tb-svc-repeater__head .button-link{padding:0 4px;text-decoration:none}
				.tb-svc-repeater__body{padding:10px;display:none}
				.tb-svc-repeater__item.is-open .tb-svc-repeater__body{display:block}
				.tb-svc-repeater__body label{display:block;margin:0 0 4px;font-weight:600}
				.tb-svc-repeater__body input[type=text],.tb-svc-repeater__body input[type=url],.tb-svc-repeater__body input[type=search],.tb-svc-repeater__body select,.tb-svc-repeater__body textarea{width:100%;margin-bottom:10px}
				.tb-svc-repeater__body textarea{min-height:70px}
				.tb-svc-repeater__body .tb-check{display:flex;gap:6px;align-items:center;font-weight:400;margin-bottom:10px}
				.tb-svc-icons{display:grid;grid-template-columns:repeat(6,1fr);gap:4px;max-height:168px;overflow:auto;border:1px solid #dcdcde;padding:4px;margin-bottom:10px;border-radius:4px}
				.tb-svc-icons button{display:flex;align-items:center;justify-content:center;height:34px;border:1px solid transparent;background:#f6f7f7;border-radius:3px;cursor:pointer;padding:0}
				.tb-svc-icons button[hidden]{display:none}
				.tb-svc-icons button[aria-pressed=true]{border-color:#2271b1;background:#f0f6fc;color:#2271b1}
				.tb-svc-repeater__img{display:flex;align-items:center;gap:8px;margin-bottom:10px}
				.tb-svc-repeater__img img{width:48px;height:48px;object-fit:contain;background:#f0f0f1;border-radius:4px}
				.tb-svc-repeater__remove{color:#b32d2e!important}
			</style>
			<?php
		}
	}
}

/**
 * All setting IDs (selective refresh).
 *
 * @return array
 */
function gradientthemes_fpe_svc_setting_ids() {
	$ids = array( 'tb_hs_svc_items' );
	foreach ( array_keys( gradientthemes_fpe_svc_defaults() ) as $key ) {
		$ids[] = 'tb_hs_svc_' . $key;
	}
	return $ids;
}

/**
 * Register the Services section.
 *
 * @param WP_Customize_Manager $wpc Customizer.
 */
function gradientthemes_fpe_svc_customize_register( $wpc ) {
	$s        = 'tb_hs_svc';
	$defaults = gradientthemes_fpe_svc_defaults();

	$wpc->add_section(
		$s,
		array(
			'title'    => esc_html__( 'Services (Store Benefits)', 'gradientthemes-frontpage-elements' ),
			'panel'    => 'tb_home_sections',
			'priority' => 20, // After Hero (10), before Product Categories (30).
		)
	);

	$heading_on = function () {
		return (bool) gradientthemes_fpe_svc( 'show_heading' );
	};

	$add = function ( $key, $sanitize, $control ) use ( $wpc, $s, $defaults ) {
		$id = 'tb_hs_svc_' . $key;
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

	$add( 'show_heading', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Show Heading Block', 'gradientthemes-frontpage-elements' ), 'description' => __( 'Turn off to use the section as a plain icon strip.', 'gradientthemes-frontpage-elements' ) ) );
	$add( 'title', 'sanitize_text_field', array( 'type' => 'text', 'label' => __( 'Section Title', 'gradientthemes-frontpage-elements' ), 'active_callback' => $heading_on ) );
	$add( 'subtitle', 'sanitize_text_field', array( 'type' => 'text', 'label' => __( 'Section Subtitle', 'gradientthemes-frontpage-elements' ), 'active_callback' => $heading_on ) );
	$add(
		'layout',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'    => 'select',
			'label'   => __( 'Layout', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'top'   => __( 'Icon top centered', 'gradientthemes-frontpage-elements' ),
				'left'  => __( 'Icon left with text', 'gradientthemes-frontpage-elements' ),
				'boxed' => __( 'Boxed cards', 'gradientthemes-frontpage-elements' ),
				'strip' => __( 'Compact strip with dividers', 'gradientthemes-frontpage-elements' ),
			),
		)
	);
	$add(
		'columns',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'    => 'select',
			'label'   => __( 'Columns on Desktop', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'3' => '3',
				'4' => '4',
				'5' => '5',
				'6' => '6',
			),
		)
	);
	$add(
		'icon_style',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'    => 'select',
			'label'   => __( 'Icon Style', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'plain'  => __( 'Plain', 'gradientthemes-frontpage-elements' ),
				'circle' => __( 'Circle background', 'gradientthemes-frontpage-elements' ),
				'square' => __( 'Rounded square background', 'gradientthemes-frontpage-elements' ),
			),
		)
	);
	$add(
		'icon_size',
		'gradientthemes_fpe_svc_sanitize_icon_size',
		array(
			'type'        => 'range',
			'label'       => __( 'Icon Size (px)', 'gradientthemes-frontpage-elements' ),
			'input_attrs' => array(
				'min'  => 14,
				'max'  => 64,
				'step' => 1,
			),
		)
	);
	$add(
		'hover',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'    => 'select',
			'label'   => __( 'Hover Effect', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'none' => __( 'None', 'gradientthemes-frontpage-elements' ),
				'lift' => __( 'Lift', 'gradientthemes-frontpage-elements' ),
				'fill' => __( 'Icon color fill', 'gradientthemes-frontpage-elements' ),
			),
		)
	);
	$add(
		'container_radius',
		'gradientthemes_fpe_svc_sanitize_padding',
		array(
			'type'        => 'range',
			'label'       => __( 'Container Border Roundness (px)', 'gradientthemes-frontpage-elements' ),
			'input_attrs' => array(
				'min'  => 0,
				'max'  => 150,
				'step' => 1,
			),
		)
	);

	// Repeater.
	gradientthemes_fpe_svc_define_control();
	$wpc->add_setting(
		'tb_hs_svc_items',
		array(
			'default'           => gradientthemes_fpe_svc_default_items_json(),
			'sanitize_callback' => 'gradientthemes_fpe_svc_sanitize_items',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		new Gradientthemes_FPE_Services_Repeater_Control(
			$wpc,
			'tb_hs_svc_items',
			array(
				'section'     => $s,
				'label'       => __( 'Services', 'gradientthemes-frontpage-elements' ),
				/* translators: %d: max items */
				'description' => sprintf( __( 'Up to %d items. Click an item to edit; use the arrows to reorder.', 'gradientthemes-frontpage-elements' ), GRADIENTTHEMES_FPE_SVC_MAX ),
			)
		)
	);

	// Colors.
	$colors = array(
		'container_bg'  => __( 'Container Background', 'gradientthemes-frontpage-elements' ),
		'bg_color'      => __( 'Section Background', 'gradientthemes-frontpage-elements' ),
		'icon_color'    => __( 'Icon', 'gradientthemes-frontpage-elements' ),
		'icon_bg'       => __( 'Icon Background', 'gradientthemes-frontpage-elements' ),
		'title_color'   => __( 'Title', 'gradientthemes-frontpage-elements' ),
		'text_color'    => __( 'Text', 'gradientthemes-frontpage-elements' ),
		'card_bg'       => __( 'Card Background', 'gradientthemes-frontpage-elements' ),
		'card_border'   => __( 'Card Border', 'gradientthemes-frontpage-elements' ),
		'divider_color' => __( 'Divider', 'gradientthemes-frontpage-elements' ),
	);
	foreach ( $colors as $key => $label ) {
		$id = 'tb_hs_svc_' . $key;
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
					'description' => 'container_bg' === $key ? __( 'Leave colors empty to use the theme defaults (Primary Color container with creamy white text).', 'gradientthemes-frontpage-elements' ) : '',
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
			'gradientthemes_fpe_svc_sanitize_padding',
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
			'tb_home_services_render',
			array(
				'selector'            => '#tb-services-partial',
				'settings'            => gradientthemes_fpe_svc_setting_ids(),
				'container_inclusive' => false,
				'render_callback'     => 'gradientthemes_fpe_svc_render',
				'fallback_refresh'    => true,
			)
		);
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_svc_customize_register', 25 );

/**
 * Assets: front page only; Dashicons only when a font icon is actually used
 * (always in the Customizer preview so switching icon types works live).
 */
function gradientthemes_fpe_svc_assets() {
	if ( ! gradientthemes_fpe_is_home_sections_page() ) {
		return;
	}
	$preview = is_customize_preview();
	if ( ! $preview && ! gradientthemes_fpe_is_section_enabled( 'services' ) ) {
		return;
	}
	wp_enqueue_style(
		'gradientthemes-frontpage-elements-home-services',
		GRADIENTTHEMES_FPE_URI . 'assets/css/home-services.css',
		gradientthemes_fpe_style_deps(),
		filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/css/home-services.css' )
	);

	$uses_font = $preview;
	if ( ! $uses_font ) {
		foreach ( gradientthemes_fpe_svc_items() as $item ) {
			if ( 'font' === $item['icon_type'] && '' !== $item['icon'] ) {
				$uses_font = true;
				break;
			}
		}
	}
	if ( $uses_font ) {
		wp_enqueue_style( 'dashicons' );
	}
}
add_action( 'wp_enqueue_scripts', 'gradientthemes_fpe_svc_assets', 26 );

/**
 * Render the section (also the selective refresh callback).
 */
function gradientthemes_fpe_svc_render() {
	if ( gradientthemes_fpe_is_home_sections_page() && ! gradientthemes_fpe_is_section_enabled( 'services' ) ) {
		return;
	}
	$items = gradientthemes_fpe_svc_items();
	if ( empty( $items ) ) {
		return;
	}
	gradientthemes_fpe_load_template( 'services-section', array( 'items' => $items ) );
}
