<?php
/**
 * Horizon Store - Modern Single Product Page Options
 *
 * Adds Customizer settings and lightweight front-end functionality for:
 * - Sticky Mobile / Desktop Add-to-Cart Bar (bottom or top)
 * - Quantity +/- Stepper Buttons
 * - Direct "Buy Now" Button (redirects straight to Checkout)
 * - Low Stock / Availability Progress Bar
 *
 * @package Horizon_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/**
 * Default values for Single Product Customizer options.
 *
 * @return array
 */
function gradientthemes_fpe_sp_defaults() {
	return array(
		'tb_sp_sidebar'             => 'none',
		'tb_sp_gallery_layout'      => 'bottom',
		'tb_sp_gallery_ratio'       => '50',
		'tb_sp_sticky_summary'      => true,
		'tb_sp_gallery_zoom'        => true,
		'tb_sp_gallery_lightbox'    => true,
		'tb_sp_sticky_atc'          => true,
		'tb_sp_sticky_atc_pos'      => 'bottom',
		'tb_sp_qty_stepper'         => true,
		'tb_sp_buy_now'             => true,
		'tb_sp_buy_now_label'       => __( 'Buy Now', 'gradientthemes-frontpage-elements' ),
		'tb_sp_low_stock_bar'       => true,
		'tb_sp_low_stock_threshold' => 10,
		'tb_sp_low_stock_message'   => __( 'Hurry! Only {count} left in stock', 'gradientthemes-frontpage-elements' ),
		'tb_sp_tabs_style'          => 'tabs',
		'tb_sp_show_breadcrumbs'    => true,
		'tb_sp_show_short_desc'     => true,
		'tb_sp_show_sku'            => true,
		'tb_sp_show_categories'     => true,
		'tb_sp_show_tags'           => true,
		'tb_sp_info_modal'          => true,
		'tb_sp_info_modal_label'    => __( 'Size Guide & Shipping', 'gradientthemes-frontpage-elements' ),
		'tb_sp_info_modal_page'     => 0,
		'tb_sp_info_modal_content'  => __( "Standard shipping takes 3–5 business days. Free shipping on orders over \$50.\n\nNot the right fit? Enjoy easy 30-day returns and exchanges on all unworn items.", 'gradientthemes-frontpage-elements' ),
		'tb_sp_related_enable'      => true,
		'tb_sp_related_heading'     => __( 'Related products', 'gradientthemes-frontpage-elements' ),
		'tb_sp_related_count'       => 8,
		'tb_sp_related_cols'        => '4',
		'tb_sp_related_layout'      => 'slider',
		'tb_sp_recent_enable'       => true,
		'tb_sp_recent_heading'      => __( 'Recently Viewed', 'gradientthemes-frontpage-elements' ),
	);
}

/**
 * List of Single Product Customizer setting keys restricted to Pro.
 *
 * @return array
 */
function gradientthemes_fpe_sp_pro_keys() {
	return array(
		'tb_sp_low_stock_bar',
		'tb_sp_low_stock_threshold',
		'tb_sp_low_stock_message',
		'tb_sp_tabs_style',
		'tb_sp_show_breadcrumbs',
		'tb_sp_show_short_desc',
		'tb_sp_show_sku',
		'tb_sp_show_categories',
		'tb_sp_show_tags',
		'tb_sp_info_modal',
		'tb_sp_info_modal_label',
		'tb_sp_info_modal_page',
		'tb_sp_info_modal_content',
		'tb_sp_related_enable',
		'tb_sp_related_heading',
		'tb_sp_related_count',
		'tb_sp_related_cols',
		'tb_sp_related_layout',
		'tb_sp_recent_enable',
		'tb_sp_recent_heading',
	);
}

/**
 * Retrieve a Single Product Customizer option with its default.
 * Pro-restricted options return their default value when Pro is inactive.
 *
 * @param string $key Setting ID.
 * @return mixed
 */
function gradientthemes_fpe_sp_option( $key ) {
	$defaults = gradientthemes_fpe_sp_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return get_theme_mod( $key, $default );
}

/**
 * Sanitize checkbox.
 *
 * @param mixed $val Raw value.
 * @return bool
 */
function gradientthemes_fpe_sp_sanitize_bool( $val ) {
	return ! empty( $val );
}

/**
 * Sanitize sidebar position.
 *
 * @param string $val Raw value.
 * @return string
 */
function gradientthemes_fpe_sp_sanitize_sidebar( $val ) {
	return in_array( $val, array( 'none', 'left', 'right' ), true ) ? $val : 'none';
}

/**
 * Sanitize gallery layout style.
 *
 * @param string $val Raw value.
 * @return string
 */
function gradientthemes_fpe_sp_sanitize_gallery_layout( $val ) {
	return in_array( $val, array( 'bottom', 'left', 'grid' ), true ) ? $val : 'bottom';
}

/**
 * Sanitize gallery width ratio.
 *
 * @param string $val Raw value.
 * @return string
 */
function gradientthemes_fpe_sp_sanitize_gallery_ratio( $val ) {
	return in_array( (string) $val, array( '45', '50', '55', '60' ), true ) ? (string) $val : '50';
}

/**
 * Sanitize sticky bar position.
 *
 * @param string $val Raw value.
 * @return string
 */
function gradientthemes_fpe_sp_sanitize_pos( $val ) {
	return in_array( $val, array( 'bottom', 'top' ), true ) ? $val : 'bottom';
}

/**
 * Sanitize product tabs style.
 *
 * @param string $val Raw value.
 * @return string
 */
function gradientthemes_fpe_sp_sanitize_tabs_style( $val ) {
	return in_array( $val, array( 'tabs', 'accordion', 'stacked' ), true ) ? $val : 'tabs';
}

/**
 * Sanitize related products count (4-12).
 *
 * @param mixed $val Raw value.
 * @return int
 */
function gradientthemes_fpe_sp_sanitize_related_count( $val ) {
	return max( 4, min( 12, absint( $val ) ) );
}

/**
 * Sanitize related products columns (3-5).
 *
 * @param mixed $val Raw value.
 * @return string
 */
function gradientthemes_fpe_sp_sanitize_related_cols( $val ) {
	return in_array( (string) $val, array( '3', '4', '5' ), true ) ? (string) $val : '4';
}

/**
 * Sanitize related products layout (slider | grid).
 *
 * @param string $val Raw value.
 * @return string
 */
function gradientthemes_fpe_sp_sanitize_related_layout( $val ) {
	return in_array( $val, array( 'slider', 'grid' ), true ) ? $val : 'slider';
}

/**
 * Sanitize low stock threshold (2-50).
 *
 * @param mixed $val Raw value.
 * @return int
 */
function gradientthemes_fpe_sp_sanitize_threshold( $val ) {
	return max( 2, min( 50, absint( $val ) ) );
}

/**
 * Register the "Product Page" Customizer section and settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function gradientthemes_fpe_sp_customize_register( $wp_customize ) {
	$defaults = gradientthemes_fpe_sp_defaults();

	$wp_customize->add_section(
		'tb_product_page_section',
		array(
			'title'       => esc_html__( 'Product Page', 'gradientthemes-frontpage-elements' ),
			'description' => esc_html__( 'Layout, gallery, and conversion options for WooCommerce single product pages.', 'gradientthemes-frontpage-elements' ),
			'priority'    => 36,
		)
	);

	// 0. Layout & Gallery.
	$wp_customize->add_setting(
		'tb_sp_sidebar',
		array(
			'default'           => $defaults['tb_sp_sidebar'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_sidebar',
		)
	);
	$wp_customize->add_control(
		'tb_sp_sidebar',
		array(
			'label'   => esc_html__( 'Product Sidebar Position', 'gradientthemes-frontpage-elements' ),
			'section' => 'tb_product_page_section',
			'type'    => 'select',
			'choices' => array(
				'none'  => esc_html__( 'None (Full Width)', 'gradientthemes-frontpage-elements' ),
				'left'  => esc_html__( 'Left Sidebar', 'gradientthemes-frontpage-elements' ),
				'right' => esc_html__( 'Right Sidebar', 'gradientthemes-frontpage-elements' ),
			),
		)
	);

	$wp_customize->add_setting(
		'tb_sp_gallery_layout',
		array(
			'default'           => $defaults['tb_sp_gallery_layout'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_gallery_layout',
		)
	);
	$wp_customize->add_control(
		'tb_sp_gallery_layout',
		array(
			'label'   => esc_html__( 'Gallery Layout Style', 'gradientthemes-frontpage-elements' ),
			'section' => 'tb_product_page_section',
			'type'    => 'select',
			'choices' => array(
				'bottom' => esc_html__( 'Thumbnails Bottom', 'gradientthemes-frontpage-elements' ),
				'left'   => esc_html__( 'Thumbnails Left (Vertical)', 'gradientthemes-frontpage-elements' ),
				'grid'   => esc_html__( 'Stacked Grid (2-Column Editorial)', 'gradientthemes-frontpage-elements' ),
			),
		)
	);

	$wp_customize->add_setting(
		'tb_sp_gallery_ratio',
		array(
			'default'           => $defaults['tb_sp_gallery_ratio'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_gallery_ratio',
		)
	);
	$wp_customize->add_control(
		'tb_sp_gallery_ratio',
		array(
			'label'   => esc_html__( 'Gallery / Summary Width Split', 'gradientthemes-frontpage-elements' ),
			'section' => 'tb_product_page_section',
			'type'    => 'select',
			'choices' => array(
				'45' => esc_html__( '45% / 55%', 'gradientthemes-frontpage-elements' ),
				'50' => esc_html__( '50% / 50%', 'gradientthemes-frontpage-elements' ),
				'55' => esc_html__( '55% / 45%', 'gradientthemes-frontpage-elements' ),
				'60' => esc_html__( '60% / 40%', 'gradientthemes-frontpage-elements' ),
			),
		)
	);

	$wp_customize->add_setting(
		'tb_sp_sticky_summary',
		array(
			'default'           => $defaults['tb_sp_sticky_summary'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'tb_sp_sticky_summary',
		array(
			'label'       => esc_html__( 'Sticky Product Summary', 'gradientthemes-frontpage-elements' ),
			'description' => esc_html__( 'Keeps title, price, and Add to Cart sticky while scrolling tall galleries.', 'gradientthemes-frontpage-elements' ),
			'section'     => 'tb_product_page_section',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'tb_sp_gallery_zoom',
		array(
			'default'           => $defaults['tb_sp_gallery_zoom'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'tb_sp_gallery_zoom',
		array(
			'label'   => esc_html__( 'Enable Gallery Hover Zoom', 'gradientthemes-frontpage-elements' ),
			'section' => 'tb_product_page_section',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'tb_sp_gallery_lightbox',
		array(
			'default'           => $defaults['tb_sp_gallery_lightbox'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'tb_sp_gallery_lightbox',
		array(
			'label'   => esc_html__( 'Enable Gallery Lightbox', 'gradientthemes-frontpage-elements' ),
			'section' => 'tb_product_page_section',
			'type'    => 'checkbox',
		)
	);

	// 1. Sticky Add-to-Cart Bar.
	$wp_customize->add_setting(
		'tb_sp_sticky_atc',
		array(
			'default'           => $defaults['tb_sp_sticky_atc'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'tb_sp_sticky_atc',
		array(
			'label'       => esc_html__( 'Sticky Add-to-Cart Bar', 'gradientthemes-frontpage-elements' ),
			'description' => esc_html__( 'Slides in on mobile and desktop once the main Add to Cart button scrolls out of view.', 'gradientthemes-frontpage-elements' ),
			'section'     => 'tb_product_page_section',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'tb_sp_sticky_atc_pos',
		array(
			'default'           => $defaults['tb_sp_sticky_atc_pos'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_pos',
		)
	);
	$wp_customize->add_control(
		'tb_sp_sticky_atc_pos',
		array(
			'label'           => esc_html__( 'Sticky Bar Position', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'select',
			'choices'         => array(
				'bottom' => esc_html__( 'Bottom of screen', 'gradientthemes-frontpage-elements' ),
				'top'    => esc_html__( 'Top of screen', 'gradientthemes-frontpage-elements' ),
			),
			'active_callback' => function () {
				return (bool) gradientthemes_fpe_sp_option( 'tb_sp_sticky_atc' );
			},
		)
	);

	// 2. Quantity +/- Stepper.
	$wp_customize->add_setting(
		'tb_sp_qty_stepper',
		array(
			'default'           => $defaults['tb_sp_qty_stepper'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'tb_sp_qty_stepper',
		array(
			'label'       => esc_html__( 'Quantity + / - Stepper Buttons', 'gradientthemes-frontpage-elements' ),
			'description' => esc_html__( 'Adds clean minus and plus buttons around quantity inputs on product and cart pages.', 'gradientthemes-frontpage-elements' ),
			'section'     => 'tb_product_page_section',
			'type'        => 'checkbox',
		)
	);

	// 3. Direct "Buy Now" Button.
	$wp_customize->add_setting(
		'tb_sp_buy_now',
		array(
			'default'           => $defaults['tb_sp_buy_now'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'tb_sp_buy_now',
		array(
			'label'       => esc_html__( 'Direct "Buy Now" Button', 'gradientthemes-frontpage-elements' ),
			'description' => esc_html__( 'Adds a Buy Now button beside Add to Cart that adds the item and goes straight to Checkout.', 'gradientthemes-frontpage-elements' ),
			'section'     => 'tb_product_page_section',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'tb_sp_buy_now_label',
		array(
			'default'           => $defaults['tb_sp_buy_now_label'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'tb_sp_buy_now_label',
		array(
			'label'           => esc_html__( '"Buy Now" Button Text', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'text',
			'active_callback' => function () {
				return (bool) gradientthemes_fpe_sp_option( 'tb_sp_buy_now' );
			},
		)
	);

	// 4. Low Stock Progress Bar.
	$wp_customize->add_setting(
		'tb_sp_low_stock_bar',
		array(
			'default'           => $defaults['tb_sp_low_stock_bar'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'tb_sp_low_stock_bar',
		array(
			'label'       => esc_html__( 'Low Stock Progress Bar', 'gradientthemes-frontpage-elements' ),
			'description' => esc_html__( 'Displays an urgency bar when stock management is enabled and stock falls at or below the threshold.', 'gradientthemes-frontpage-elements' ),
			'section'     => 'tb_product_page_section',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'tb_sp_low_stock_threshold',
		array(
			'default'           => $defaults['tb_sp_low_stock_threshold'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_threshold',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'tb_sp_low_stock_threshold',
		array(
			'label'           => esc_html__( 'Low Stock Threshold', 'gradientthemes-frontpage-elements' ),
			'description'     => esc_html__( 'Show the urgency bar when remaining stock is at or below this number (2–50).', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'number',
			'input_attrs'     => array(
				'min'  => 2,
				'max'  => 50,
				'step' => 1,
			),
			'active_callback' => function () {
				return (bool) gradientthemes_fpe_sp_option( 'tb_sp_low_stock_bar' );
			},
		)
	);

	$wp_customize->add_setting(
		'tb_sp_low_stock_message',
		array(
			'default'           => $defaults['tb_sp_low_stock_message'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'tb_sp_low_stock_message',
		array(
			'label'           => esc_html__( 'Low Stock Message', 'gradientthemes-frontpage-elements' ),
			'description'     => esc_html__( 'Use {count} where the remaining stock number should appear.', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'text',
			'active_callback' => function () {
				return (bool) gradientthemes_fpe_sp_option( 'tb_sp_low_stock_bar' );
			},
		)
	);

	// 5. Content & Tabs.
	$wp_customize->add_setting(
		'tb_sp_tabs_style',
		array(
			'default'           => $defaults['tb_sp_tabs_style'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_tabs_style',
		)
	);
	$wp_customize->add_control(
		'tb_sp_tabs_style',
		array(
			'label'   => esc_html__( 'Product Tabs Style', 'gradientthemes-frontpage-elements' ),
			'section' => 'tb_product_page_section',
			'type'    => 'select',
			'choices' => array(
				'tabs'      => esc_html__( 'Classic Tabs', 'gradientthemes-frontpage-elements' ),
				'accordion' => esc_html__( 'Accordion (Collapsible Panels)', 'gradientthemes-frontpage-elements' ),
				'stacked'   => esc_html__( 'Stacked Sections', 'gradientthemes-frontpage-elements' ),
			),
		)
	);

	// Element Visibility Toggles.
	$visibility_toggles = array(
		'tb_sp_show_breadcrumbs'      => esc_html__( 'Show Breadcrumbs', 'gradientthemes-frontpage-elements' ),
		'tb_sp_show_short_desc'       => esc_html__( 'Show Short Description', 'gradientthemes-frontpage-elements' ),
		'tb_sp_show_sku'              => esc_html__( 'Show SKU', 'gradientthemes-frontpage-elements' ),
		'tb_sp_show_categories'       => esc_html__( 'Show Categories', 'gradientthemes-frontpage-elements' ),
		'tb_sp_show_tags'             => esc_html__( 'Show Tags', 'gradientthemes-frontpage-elements' ),
	);
	foreach ( $visibility_toggles as $setting_id => $label ) {
		$wp_customize->add_setting(
			$setting_id,
			array(
				'default'           => $defaults[ $setting_id ],
				'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
			)
		);
		$wp_customize->add_control(
			$setting_id,
			array(
				'label'   => $label,
				'section' => 'tb_product_page_section',
				'type'    => 'checkbox',
			)
		);
	}

	// Size Guide / Shipping Info Modal.
	$wp_customize->add_setting(
		'tb_sp_info_modal',
		array(
			'default'           => $defaults['tb_sp_info_modal'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'tb_sp_info_modal',
		array(
			'label'       => esc_html__( 'Show Size Guide / Shipping Info Modal', 'gradientthemes-frontpage-elements' ),
			'description' => esc_html__( 'Displays a lightweight modal link beside the product actions.', 'gradientthemes-frontpage-elements' ),
			'section'     => 'tb_product_page_section',
			'type'        => 'checkbox',
		)
	);

	$info_modal_active = function () {
		return (bool) gradientthemes_fpe_sp_option( 'tb_sp_info_modal' );
	};

	$wp_customize->add_setting(
		'tb_sp_info_modal_label',
		array(
			'default'           => $defaults['tb_sp_info_modal_label'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'tb_sp_info_modal_label',
		array(
			'label'           => esc_html__( 'Info Modal Link Text', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'text',
			'active_callback' => $info_modal_active,
		)
	);

	$wp_customize->add_setting(
		'tb_sp_info_modal_page',
		array(
			'default'           => $defaults['tb_sp_info_modal_page'],
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'tb_sp_info_modal_page',
		array(
			'label'           => esc_html__( 'Info Modal Page (Optional)', 'gradientthemes-frontpage-elements' ),
			'description'     => esc_html__( 'Select a WordPress page to load inside the modal, or leave unselected to use the custom text below.', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'dropdown-pages',
			'allow_addition'  => true,
			'active_callback' => $info_modal_active,
		)
	);

	$wp_customize->add_setting(
		'tb_sp_info_modal_content',
		array(
			'default'           => $defaults['tb_sp_info_modal_content'],
			'sanitize_callback' => 'wp_kses_post',
		)
	);
	$wp_customize->add_control(
		'tb_sp_info_modal_content',
		array(
			'label'           => esc_html__( 'Info Modal Custom Content', 'gradientthemes-frontpage-elements' ),
			'description'     => esc_html__( 'Used when no page is selected above. Basic HTML allowed.', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'textarea',
			'active_callback' => $info_modal_active,
		)
	);

	// 6. Cross-Sells & Discovery (Related Products & Recently Viewed).
	$wp_customize->add_setting(
		'tb_sp_related_enable',
		array(
			'default'           => $defaults['tb_sp_related_enable'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'tb_sp_related_enable',
		array(
			'label'   => esc_html__( 'Show Related Products', 'gradientthemes-frontpage-elements' ),
			'section' => 'tb_product_page_section',
			'type'    => 'checkbox',
		)
	);

	$related_active = function () {
		return (bool) gradientthemes_fpe_sp_option( 'tb_sp_related_enable' );
	};

	$wp_customize->add_setting(
		'tb_sp_related_heading',
		array(
			'default'           => $defaults['tb_sp_related_heading'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'tb_sp_related_heading',
		array(
			'label'           => esc_html__( 'Related Products Heading', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'text',
			'active_callback' => $related_active,
		)
	);

	$wp_customize->add_setting(
		'tb_sp_related_layout',
		array(
			'default'           => $defaults['tb_sp_related_layout'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_related_layout',
		)
	);
	$wp_customize->add_control(
		'tb_sp_related_layout',
		array(
			'label'           => esc_html__( 'Related Products Layout', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'select',
			'choices'         => array(
				'slider' => esc_html__( 'Slider', 'gradientthemes-frontpage-elements' ),
				'grid'   => esc_html__( 'Grid', 'gradientthemes-frontpage-elements' ),
			),
			'active_callback' => $related_active,
		)
	);

	$wp_customize->add_setting(
		'tb_sp_related_count',
		array(
			'default'           => $defaults['tb_sp_related_count'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_related_count',
		)
	);
	$wp_customize->add_control(
		'tb_sp_related_count',
		array(
			'label'           => esc_html__( 'Related Products Count (4–12)', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'number',
			'input_attrs'     => array(
				'min'  => 4,
				'max'  => 12,
				'step' => 1,
			),
			'active_callback' => $related_active,
		)
	);

	$wp_customize->add_setting(
		'tb_sp_related_cols',
		array(
			'default'           => $defaults['tb_sp_related_cols'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_related_cols',
		)
	);
	$wp_customize->add_control(
		'tb_sp_related_cols',
		array(
			'label'           => esc_html__( 'Related Products Columns (Desktop)', 'gradientthemes-frontpage-elements' ),
			'section'         => 'tb_product_page_section',
			'type'            => 'select',
			'choices'         => array(
				'3' => '3',
				'4' => '4',
				'5' => '5',
			),
			'active_callback' => $related_active,
		)
	);

	// Recently Viewed Products Slider.
	$wp_customize->add_setting(
		'tb_sp_recent_enable',
		array(
			'default'           => $defaults['tb_sp_recent_enable'],
			'sanitize_callback' => 'gradientthemes_fpe_sp_sanitize_bool',
		)
	);
	$wp_customize->add_control(
		'tb_sp_recent_enable',
		array(
			'label'       => esc_html__( 'Show Recently Viewed Products Slider', 'gradientthemes-frontpage-elements' ),
			'description' => esc_html__( 'Lightweight localStorage-powered strip at the bottom of the product page.', 'gradientthemes-frontpage-elements' ),
			'section'     => 'tb_product_page_section',
			'type'        => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'tb_sp_recent_heading',
		array(
			'default'           => $defaults['tb_sp_recent_heading'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
		$wp_customize->add_control(
			'tb_sp_recent_heading',
			array(
				'label'           => esc_html__( 'Recently Viewed Heading', 'gradientthemes-frontpage-elements' ),
				'section'         => 'tb_product_page_section',
				'type'            => 'text',
				'active_callback' => function () {
					return (bool) gradientthemes_fpe_sp_option( 'tb_sp_recent_enable' );
				},
			)
		);
	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			'tb_sp_related_heading',
				array(
					'selector'            => '.tb-related-products .tb-section__title',
					'settings'            => array( 'tb_sp_related_heading' ),
					'container_inclusive' => false,
					'render_callback'     => function () {
						$h = trim( (string) gradientthemes_fpe_sp_option( 'tb_sp_related_heading' ) );
						return esc_html( '' !== $h ? $h : __( 'Related products', 'gradientthemes-frontpage-elements' ) );
					},
					'fallback_refresh'    => true,
				)
			);

			$wp_customize->selective_refresh->add_partial(
				'tb_sp_recent_heading',
				array(
					'selector'            => '.tb-recent-products .tb-section__title',
					'settings'            => array( 'tb_sp_recent_heading' ),
					'container_inclusive' => false,
					'render_callback'     => function () {
						$h = trim( (string) gradientthemes_fpe_sp_option( 'tb_sp_recent_heading' ) );
						return esc_html( '' !== $h ? $h : __( 'Recently Viewed', 'gradientthemes-frontpage-elements' ) );
					},
					'fallback_refresh'    => true,
				)
			);

			$wp_customize->selective_refresh->add_partial(
				'tb_sp_tabs_style',
				array(
					'selector'            => '.woocommerce-tabs, .tb-sp-tabs',
					'settings'            => array( 'tb_sp_tabs_style' ),
					'container_inclusive' => false,
					'fallback_refresh'    => true,
				)
			);

			$wp_customize->selective_refresh->add_partial(
				'tb_sp_info_modal_label',
				array(
					'selector'            => '.tb-sp-info-trigger-wrap',
					'settings'            => array( 'tb_sp_info_modal_label' ),
					'container_inclusive' => true,
					'render_callback'     => 'gradientthemes_fpe_sp_info_modal_trigger',
					'fallback_refresh'    => true,
				)
			);

			$wp_customize->selective_refresh->add_partial(
				'tb_sp_low_stock_message',
				array(
					'selector'            => '.tb-low-stock',
					'settings'            => array( 'tb_sp_low_stock_message', 'tb_sp_low_stock_threshold' ),
					'container_inclusive' => true,
					'render_callback'     => 'gradientthemes_fpe_sp_low_stock_bar',
					'fallback_refresh'    => true,
				)
			);

		$wp_customize->selective_refresh->add_partial(
			'tb_sp_gallery_layout',
			array(
				'selector'            => '.tb-single-product-gallery',
				'settings'            => array( 'tb_sp_gallery_layout' ),
				'container_inclusive' => false,
				'fallback_refresh'    => true,
			)
		);

		$wp_customize->selective_refresh->add_partial(
			'tb_sp_sticky_atc_pos',
			array(
				'selector'            => '#tb-sticky-atc',
				'settings'            => array( 'tb_sp_sticky_atc_pos', 'tb_sp_sticky_atc' ),
				'container_inclusive' => true,
				'render_callback'     => 'gradientthemes_fpe_sp_sticky_atc_bar',
				'fallback_refresh'    => true,
			)
		);

		$wp_customize->selective_refresh->add_partial(
			'tb_sp_qty_stepper',
			array(
				'selector'            => '.single-product div.product form.cart .quantity',
				'settings'            => array( 'tb_sp_qty_stepper' ),
				'container_inclusive' => false,
				'fallback_refresh'    => true,
			)
		);

		$wp_customize->selective_refresh->add_partial(
			'tb_sp_buy_now_label',
			array(
				'selector'            => '.tb-buy-now-wrap',
				'settings'            => array( 'tb_sp_buy_now_label' ),
				'container_inclusive' => true,
				'render_callback'     => 'gradientthemes_fpe_sp_buy_now_button',
				'fallback_refresh'    => true,
			)
		);
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_sp_customize_register', 25 );

/**
 * Enqueue Single Product CSS & Vanilla JS (also loads on Cart when quantity stepper is enabled).
 */
function gradientthemes_fpe_sp_assets() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	$is_product = is_product();
	$is_cart    = is_cart() && (bool) gradientthemes_fpe_sp_option( 'tb_sp_qty_stepper' );

	if ( ! $is_product && ! $is_cart ) {
		return;
	}

	$css_path = GRADIENTTHEMES_FPE_DIR . 'assets/css/single-product.css';
	$js_path  = GRADIENTTHEMES_FPE_DIR . 'assets/js/single-product.js';

	if ( file_exists( $css_path ) ) {
		$css_deps = array();
		if ( wp_style_is( 'horizon-store-style', 'registered' ) ) {
			$css_deps[] = 'horizon-store-style';
		}
		wp_enqueue_style(
			'horizon-store-single-product',
			GRADIENTTHEMES_FPE_URI . 'assets/css/single-product.css',
			$css_deps,
			filemtime( $css_path )
		);
	}

	if ( file_exists( $js_path ) ) {
		$js_deps = array();
		if ( $is_product && wp_script_is( 'horizon-store-swiper', 'registered' ) ) {
			$js_deps[] = 'horizon-store-swiper';
		}
		wp_enqueue_script(
			'horizon-store-single-product',
			GRADIENTTHEMES_FPE_URI . 'assets/js/single-product.js',
			$js_deps,
			filemtime( $js_path ),
			true
		);

		if ( $is_product ) {
			wp_localize_script(
				'horizon-store-single-product',
				'horizonStoreSingleProductParams',
				array(
					'ajaxUrl'   => esc_url( admin_url( 'admin-ajax.php' ) ),
					'nonce'     => wp_create_nonce( 'horizon_store_sp_recent_nonce' ),
					'productId' => absint( get_the_ID() ),
				)
			);
		}
	}
}
add_action( 'wp_enqueue_scripts', 'gradientthemes_fpe_sp_assets', 26 );

/**
 * Toggle WooCommerce gallery features (Zoom, Lightbox, Slider for Stacked Grid)
 * based on Product Page Customizer settings before scripts are enqueued.
 */
function gradientthemes_fpe_sp_configure_gallery_features() {
	if ( ! is_product() ) {
		return;
	}

	if ( ! gradientthemes_fpe_sp_option( 'tb_sp_gallery_zoom' ) ) {
		remove_theme_support( 'wc-product-gallery-zoom' );
	}

	if ( ! gradientthemes_fpe_sp_option( 'tb_sp_gallery_lightbox' ) ) {
		remove_theme_support( 'wc-product-gallery-lightbox' );
	}

	if ( 'grid' === gradientthemes_fpe_sp_sanitize_gallery_layout( gradientthemes_fpe_sp_option( 'tb_sp_gallery_layout' ) ) ) {
		remove_theme_support( 'wc-product-gallery-slider' );
	}

	if ( ! gradientthemes_fpe_sp_option( 'tb_sp_show_breadcrumbs' ) ) {
		remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
	}

	if ( ! gradientthemes_fpe_sp_option( 'tb_sp_show_short_desc' ) ) {
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
	}

	if ( ! gradientthemes_fpe_sp_option( 'tb_sp_related_enable' ) ) {
		remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
	}
}
add_action( 'wp', 'gradientthemes_fpe_sp_configure_gallery_features', 20 );

/**
 * Add body classes for Single Product layout, gallery, sticky summary, and quantity stepper.
 *
 * @param array $classes Body classes.
 * @return array
 */
function gradientthemes_fpe_sp_body_class( $classes ) {
	if ( ( is_product() || is_cart() ) && (bool) gradientthemes_fpe_sp_option( 'tb_sp_qty_stepper' ) ) {
		$classes[] = 'tb-has-qty-stepper';
	}
	if ( is_product() ) {
		$classes[] = 'tb-sp-sidebar-' . gradientthemes_fpe_sp_sanitize_sidebar( gradientthemes_fpe_sp_option( 'tb_sp_sidebar' ) );
		$classes[] = 'tb-sp-gallery-' . gradientthemes_fpe_sp_sanitize_gallery_layout( gradientthemes_fpe_sp_option( 'tb_sp_gallery_layout' ) );
		$classes[] = 'tb-sp-ratio-' . gradientthemes_fpe_sp_sanitize_gallery_ratio( gradientthemes_fpe_sp_option( 'tb_sp_gallery_ratio' ) );
		if ( (bool) gradientthemes_fpe_sp_option( 'tb_sp_sticky_summary' ) ) {
			$classes[] = 'tb-sp-sticky-summary';
		}
	}
	return $classes;
}
add_filter( 'body_class', 'gradientthemes_fpe_sp_body_class' );

/**
 * 1. Quantity Stepper Buttons (+/-) around WooCommerce quantity inputs.
 */
function gradientthemes_fpe_sp_qty_minus() {
	if ( ! gradientthemes_fpe_sp_option( 'tb_sp_qty_stepper' ) ) {
		return;
	}
	echo '<button type="button" class="tb-qty-btn tb-qty-btn--minus" aria-label="' . esc_attr__( 'Decrease quantity', 'gradientthemes-frontpage-elements' ) . '">&minus;</button>';
}
add_action( 'woocommerce_before_quantity_input_field', 'gradientthemes_fpe_sp_qty_minus', 10 );

function gradientthemes_fpe_sp_qty_plus() {
	if ( ! gradientthemes_fpe_sp_option( 'tb_sp_qty_stepper' ) ) {
		return;
	}
	echo '<button type="button" class="tb-qty-btn tb-qty-btn--plus" aria-label="' . esc_attr__( 'Increase quantity', 'gradientthemes-frontpage-elements' ) . '">&plus;</button>';
}
add_action( 'woocommerce_after_quantity_input_field', 'gradientthemes_fpe_sp_qty_plus', 10 );

/**
 * 2. Direct "Buy Now" Button beside Add to Cart.
 */
function gradientthemes_fpe_sp_buy_now_button() {
	if ( ! is_product() || ! gradientthemes_fpe_sp_option( 'tb_sp_buy_now' ) ) {
		return;
	}
	global $product;
	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product( get_the_ID() );
	}
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	if ( $product->is_type( 'external' ) || $product->is_type( 'grouped' ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}

	$label = trim( (string) gradientthemes_fpe_sp_option( 'tb_sp_buy_now_label' ) );
	if ( '' === $label ) {
		$label = __( 'Buy Now', 'gradientthemes-frontpage-elements' );
	}
	?>
	<span class="tb-buy-now-wrap">
		<button type="button" class="button tb-buy-now-btn" data-tb-buy-now>
			<?php echo esc_html( $label ); ?>
		</button>
	</span>
	<?php
}
add_action( 'woocommerce_after_add_to_cart_button', 'gradientthemes_fpe_sp_buy_now_button', 15 );

/**
 * Redirect straight to Checkout when the Buy Now flag is submitted.
 *
 * @param string $url Default redirect URL.
 * @return string
 */
function gradientthemes_fpe_sp_buy_now_redirect( $url ) {
	if ( ! empty( $_REQUEST['tb_buy_now'] ) && '1' === (string) wp_unslash( $_REQUEST['tb_buy_now'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$checkout_url = wc_get_checkout_url();
		if ( $checkout_url ) {
			return $checkout_url;
		}
	}
	return $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', 'gradientthemes_fpe_sp_buy_now_redirect', 99 );

/**
 * 3. Low Stock / Availability Progress Bar (above Add to Cart form).
 */
function gradientthemes_fpe_sp_low_stock_bar() {
	if ( ! is_product() || ! gradientthemes_fpe_sp_option( 'tb_sp_low_stock_bar' ) ) {
		return;
	}
	global $product;
	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product( get_the_ID() );
	}
	if ( ! $product instanceof WC_Product || ! $product->is_in_stock() ) {
		return;
	}

	$threshold = gradientthemes_fpe_sp_sanitize_threshold( gradientthemes_fpe_sp_option( 'tb_sp_low_stock_threshold' ) );
	$qty       = null;

	if ( $product->managing_stock() ) {
		$qty = $product->get_stock_quantity();
	} elseif ( $product->is_type( 'variable' ) ) {
		$total_var_stock = 0;
		$has_managed_var = false;
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( $variation && $variation->managing_stock() && $variation->is_in_stock() ) {
				$var_qty = $variation->get_stock_quantity();
				if ( null !== $var_qty && $var_qty > 0 ) {
					$total_var_stock += (int) $var_qty;
					$has_managed_var  = true;
				}
			}
		}
		if ( $has_managed_var ) {
			$qty = $total_var_stock;
		}
	}

	$is_preview_sample = false;
	if ( null === $qty || $qty <= 0 || $qty > $threshold ) {
		if ( is_customize_preview() ) {
			$qty               = min( 3, $threshold );
			$is_preview_sample = true;
		} else {
			return;
		}
	}

	$percent = max( 8, min( 100, (int) round( ( $qty / $threshold ) * 100 ) ) );
	$is_crit = $qty <= max( 2, (int) floor( $threshold * 0.3 ) );
	$msg_tpl = trim( (string) gradientthemes_fpe_sp_option( 'tb_sp_low_stock_message' ) );
	if ( '' === $msg_tpl ) {
		$msg_tpl = __( 'Hurry! Only {count} left in stock', 'gradientthemes-frontpage-elements' );
	}
	$message = str_replace( '{count}', (string) (int) $qty, $msg_tpl );
	?>
	<div class="tb-low-stock<?php echo $is_crit ? ' is-critical' : ''; ?>" role="status" aria-live="polite">
		<div class="tb-low-stock__label">
			<span class="tb-low-stock__dot" aria-hidden="true"></span>
			<span>
				<?php
				echo esc_html( $message );
				if ( $is_preview_sample ) {
					echo ' <small>(' . esc_html__( 'Preview — enable Track stock quantity on a product', 'gradientthemes-frontpage-elements' ) . ')</small>';
				}
				?>
			</span>
		</div>
		<div class="tb-low-stock__track" aria-hidden="true">
			<span class="tb-low-stock__fill" style="width: <?php echo esc_attr( $percent ); ?>%;"></span>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'gradientthemes_fpe_sp_low_stock_bar', 28 );

/**
 * 4. Sticky Mobile / Desktop Add-to-Cart Bar in wp_footer on single product pages.
 */
function gradientthemes_fpe_sp_sticky_atc_bar() {
	if ( ! is_product() || ! gradientthemes_fpe_sp_option( 'tb_sp_sticky_atc' ) ) {
		return;
	}

	global $product;
	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product( get_the_ID() );
	}
	if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}

	$pos       = gradientthemes_fpe_sp_sanitize_pos( gradientthemes_fpe_sp_option( 'tb_sp_sticky_atc_pos' ) );
	$is_simple = $product->is_type( 'simple' );
	$btn_text  = $is_simple ? $product->single_add_to_cart_text() : __( 'Select Options', 'gradientthemes-frontpage-elements' );
	$thumb     = $product->get_image(
		'woocommerce_gallery_thumbnail',
		array(
			'class'   => 'tb-sticky-atc__thumb',
			'loading' => 'lazy',
		)
	);
	?>
	<aside
		id="tb-sticky-atc"
		class="tb-sticky-atc tb-sticky-atc--<?php echo esc_attr( $pos ); ?>"
		data-tb-sticky-atc
		data-product-type="<?php echo esc_attr( $product->get_type() ); ?>"
		aria-label="<?php echo esc_attr__( 'Quick Add to Cart', 'gradientthemes-frontpage-elements' ); ?>"
		aria-hidden="true"
	>
		<div class="tb-container tb-sticky-atc__inner">
			<div class="tb-sticky-atc__product">
				<?php if ( $thumb ) : ?>
					<div class="tb-sticky-atc__media"><?php echo wp_kses_post( $thumb ); ?></div>
				<?php endif; ?>
				<div class="tb-sticky-atc__meta">
					<span class="tb-sticky-atc__title"><?php echo esc_html( $product->get_name() ); ?></span>
					<span class="tb-sticky-atc__price" data-tb-sticky-price><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
				</div>
			</div>

			<div class="tb-sticky-atc__actions">
				<button
					type="button"
					class="button tb-btn tb-btn-primary tb-sticky-atc__btn"
					data-tb-sticky-trigger="<?php echo $is_simple ? 'submit' : 'scroll'; ?>"
				>
					<?php echo esc_html( $btn_text ); ?>
				</button>
				<button
					type="button"
					class="tb-reset-btn tb-sticky-atc__dismiss"
					data-tb-sticky-dismiss
					aria-label="<?php echo esc_attr__( 'Dismiss quick add bar', 'gradientthemes-frontpage-elements' ); ?>"
					title="<?php echo esc_attr__( 'Dismiss', 'gradientthemes-frontpage-elements' ); ?>"
				>
					<?php echo wp_kses( function_exists( 'horizon_store_icon' ) ? horizon_store_icon( 'close' ) : '&times;', gradientthemes_fpe_svg_allowed_html() ); ?>
				</button>
			</div>
		</div>
	</aside>
	<?php
}
add_action( 'wp_footer', 'gradientthemes_fpe_sp_sticky_atc_bar', 18 );

/**
 * 5. Size Guide / Shipping Info Modal Trigger Link (under Add to Cart / Wishlist).
 */
function gradientthemes_fpe_sp_info_modal_trigger() {
	if ( ! is_product() || ! gradientthemes_fpe_sp_option( 'tb_sp_info_modal' ) ) {
		return;
	}
	$label = trim( (string) gradientthemes_fpe_sp_option( 'tb_sp_info_modal_label' ) );
	if ( '' === $label ) {
		$label = __( 'Size Guide & Shipping', 'gradientthemes-frontpage-elements' );
	}
	?>
	<div class="tb-sp-info-trigger-wrap">
		<button type="button" class="tb-reset-btn tb-sp-info-trigger" data-tb-modal-open="tb-sp-info-modal" aria-haspopup="dialog" aria-controls="tb-sp-info-modal">
			<svg class="tb-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
			<span><?php echo esc_html( $label ); ?></span>
		</button>
	</div>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'gradientthemes_fpe_sp_info_modal_trigger', 36 );

/**
 * Render the Size Guide / Shipping Info Modal dialog in wp_footer.
 */
function gradientthemes_fpe_sp_info_modal_dialog() {
	if ( ! is_product() || ! gradientthemes_fpe_sp_option( 'tb_sp_info_modal' ) ) {
		return;
	}

	$label   = trim( (string) gradientthemes_fpe_sp_option( 'tb_sp_info_modal_label' ) );
	$page_id = absint( gradientthemes_fpe_sp_option( 'tb_sp_info_modal_page' ) );
	$title   = '' !== $label ? $label : __( 'Size Guide & Shipping', 'gradientthemes-frontpage-elements' );
	$content = '';

	if ( $page_id > 0 ) {
		$page = get_post( $page_id );
		if ( $page && 'publish' === $page->post_status ) {
			$title   = get_the_title( $page );
			$content = apply_filters( 'the_content', $page->post_content );
		}
	}

	if ( '' === $content ) {
		$raw     = (string) gradientthemes_fpe_sp_option( 'tb_sp_info_modal_content' );
		$content = wpautop( wp_kses_post( $raw ) );
	}
	?>
	<div id="tb-sp-info-modal" class="tb-sp-modal" role="dialog" aria-modal="true" aria-labelledby="tb-sp-info-modal-title" hidden>
		<div class="tb-sp-modal__backdrop" data-tb-modal-close></div>
		<div class="tb-sp-modal__dialog tb-organic-card" role="document">
			<div class="tb-sp-modal__header">
				<h2 id="tb-sp-info-modal-title" class="tb-sp-modal__title"><?php echo esc_html( $title ); ?></h2>
				<button type="button" class="tb-reset-btn tb-sp-modal__close" data-tb-modal-close aria-label="<?php echo esc_attr__( 'Close modal', 'gradientthemes-frontpage-elements' ); ?>">
					<?php echo wp_kses( function_exists( 'horizon_store_icon' ) ? horizon_store_icon( 'close' ) : '&times;', gradientthemes_fpe_svg_allowed_html() ); ?>
				</button>
			</div>
			<div class="tb-sp-modal__body entry-content">
				<?php echo wp_kses_post( $content ); ?>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'gradientthemes_fpe_sp_info_modal_dialog', 22 );

/**
 * 7. Recently Viewed Products Slider mount (populated via AJAX from localStorage).
 */
function gradientthemes_fpe_sp_recent_products_mount() {
	if ( ! is_product() || ! gradientthemes_fpe_sp_option( 'tb_sp_recent_enable' ) ) {
		return;
	}

	$heading = trim( (string) gradientthemes_fpe_sp_option( 'tb_sp_recent_heading' ) );
	if ( '' === $heading ) {
		$heading = __( 'Recently Viewed', 'gradientthemes-frontpage-elements' );
	}
	?>
	<section id="tb-recent-products" class="products tb-section tb-recent-products" data-tb-recent-products hidden>
		<div class="tb-section__head">
			<div class="tb-section__heading">
				<h2 class="tb-section__title"><?php echo esc_html( $heading ); ?></h2>
			</div>
			<?php if ( function_exists( 'horizon_store_carousel_nav' ) ) : ?>
				<div class="tb-section__actions">
					<?php horizon_store_carousel_nav( $heading ); ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="tb-carousel tb-product-carousel tb-recent-carousel">
			<div class="tb-carousel__viewport">
				<div class="swiper">
					<div class="swiper-wrapper" data-tb-recent-slides></div>
				</div>
			</div>
		</div>
	</section>
	<?php
}
add_action( 'woocommerce_after_single_product_summary', 'gradientthemes_fpe_sp_recent_products_mount', 25 );

/**
 * AJAX Handler: Render product card slides for Recently Viewed product IDs.
 */
function gradientthemes_fpe_ajax_recent_products() {
	check_ajax_referer( 'horizon_store_sp_recent_nonce', 'nonce' );

	if ( ! class_exists( 'WooCommerce' ) ) {
		wp_send_json_error();
	}

	$raw_ids = isset( $_POST['ids'] ) ? wp_unslash( $_POST['ids'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( function_exists( 'gradientthemes_fpe_sanitize_product_ids' ) ) {
		$ids = gradientthemes_fpe_sanitize_product_ids( $raw_ids, 12 );
	} else {
		$ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', (array) $raw_ids ) ) ) ), 0, 12 );
	}

	if ( empty( $ids ) ) {
		wp_send_json_success(
			array(
				'count' => 0,
				'html'  => '',
			)
		);
	}

	ob_start();
	$rendered = 0;
	foreach ( $ids as $pid ) {
		$prod = wc_get_product( $pid );
		if ( ! $prod || ! $prod->is_visible() || 'publish' !== get_post_status( $pid ) ) {
			continue;
		}
		$post_object = get_post( $pid );
		if ( ! $post_object ) {
			continue;
		}
		setup_postdata( $GLOBALS['post'] =& $post_object ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, Squiz.PHP.DisallowMultipleAssignments.Found
		echo '<div class="swiper-slide">';
		get_template_part(
			'template-parts/product-card',
			null,
			array(
				'product' => $prod,
				'tag'     => 'div',
			)
		);
		echo '</div>';
		$rendered++;
	}
	wp_reset_postdata();

	wp_send_json_success(
		array(
			'count' => $rendered,
			'html'  => ob_get_clean(),
		)
	);
}
add_action( 'wp_ajax_gradientthemes_fpe_recent_products', 'gradientthemes_fpe_ajax_recent_products' );
add_action( 'wp_ajax_nopriv_gradientthemes_fpe_recent_products', 'gradientthemes_fpe_ajax_recent_products' );
