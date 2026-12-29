<?php
/**
 * Plugin Name:       Gradientthemes Front Page Elements
 * Description:       Companion plugin for Horizon Store adding customizable front-page sections, WooCommerce Wishlist & Compare, Product Page options, Social Share, Top Sales Banner, Newsletter tools, and Starter Demo Import.
 * Version:           1.0.3
 * Requires at least: 5.8
 * Requires PHP:      7.0
 * Author:            gradientthemes
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gradientthemes-frontpage-elements
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GRADIENTTHEMES_FPE_VERSION' ) ) {
	$gradientthemes_fpe_data = get_file_data( __FILE__, array( 'Version' => 'Version' ) );
	define( 'GRADIENTTHEMES_FPE_VERSION', ! empty( $gradientthemes_fpe_data['Version'] ) ? $gradientthemes_fpe_data['Version'] : '1.0.0' );
}
if ( ! defined( 'GRADIENTTHEMES_FPE_DIR' ) ) {
	define( 'GRADIENTTHEMES_FPE_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'GRADIENTTHEMES_FPE_URI' ) ) {
	define( 'GRADIENTTHEMES_FPE_URI', plugin_dir_url( __FILE__ ) );
}

/**
 * Checkbox sanitizer.
 *
 * @param mixed $value Value.
 * @return bool
 */
function gradientthemes_fpe_sanitize_checkbox( $value ) {
	return ! empty( $value );
}

/**
 * Select / radio sanitizer against the control's choices.
 *
 * @param mixed                $value   Value.
 * @param WP_Customize_Setting $setting Setting.
 * @return mixed
 */
function gradientthemes_fpe_sanitize_select( $value, $setting ) {
	$control = $setting->manager->get_control( $setting->id );
	$choices = $control ? $control->choices : array();
	return array_key_exists( $value, $choices ) ? $value : $setting->default;
}

/**
 * Inline SVG icons helper (uses theme helper when available, otherwise built-in SVGs).
 *
 * @param string $name Icon key.
 * @return string SVG markup.
 */
function gradientthemes_fpe_icon( $name ) {
	if ( 'whatsapp' === $name ) {
		return '<svg class="tb-icon tb-icon--whatsapp" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 20l1.3-3.8A8.5 8.5 0 1 1 8 19z"/><path d="M9.2 8.6c0 3 2.6 5.9 5.8 6.2l1-1.4-1.9-1-0.8.8c-1-.4-2.2-1.6-2.6-2.6l.8-.8-1-1.9z"/></svg>';
	}
	if ( function_exists( 'horizon_store_icon' ) ) {
		return horizon_store_icon( $name );
	}
	$paths = array(
		'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'prev'      => '<path d="M15 5l-7 7 7 7"/>',
		'next'      => '<path d="M9 5l7 7-7 7"/>',
		'check'     => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'facebook'  => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8.5a.5.5 0 0 1 .5-.5z"/>',
		'instagram' => '<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.8"/><circle cx="17" cy="7" r=".6"/>',
		'twitter'   => '<path d="M5 4l14 16M19 4L5 20"/>',
		'linkedin'  => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 11v5M8 8v.01M12 16v-5M12 13c0-2.5 4-2.5 4 0v3"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="tb-icon tb-icon--' . esc_attr( $name ) . '" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Allowed HTML tags/attributes for inline SVG icons and icon wrappers via wp_kses().
 *
 * @return array
 */
function gradientthemes_fpe_svg_allowed_html() {
	return array(
		'svg'      => array(
			'class'           => true,
			'width'           => true,
			'height'          => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'focusable'       => true,
			'role'            => true,
		),
		'path'     => array(
			'd'               => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		),
		'circle'   => array(
			'cx'   => true,
			'cy'   => true,
			'r'    => true,
			'fill' => true,
		),
		'rect'     => array(
			'x'      => true,
			'y'      => true,
			'width'  => true,
			'height' => true,
			'rx'     => true,
			'ry'     => true,
			'fill'   => true,
		),
		'line'     => array(
			'x1' => true,
			'y1' => true,
			'x2' => true,
			'y2' => true,
		),
		'polyline' => array(
			'points' => true,
		),
		'polygon'  => array(
			'points' => true,
		),
		'span'     => array(
			'class'       => true,
			'aria-hidden' => true,
			'aria-label'  => true,
			'role'        => true,
		),
		'img'      => array(
			'src'      => true,
			'srcset'   => true,
			'sizes'    => true,
			'alt'      => true,
			'class'    => true,
			'width'    => true,
			'height'   => true,
			'loading'  => true,
			'decoding' => true,
		),
	);
}

/**
 * Allowed HTML tags/attributes for plugin widgets, buttons, and form shortcodes via wp_kses().
 *
 * @return array
 */
function gradientthemes_fpe_html_allowed_html() {
	if ( function_exists( 'horizon_store_shortcode_allowed_html' ) ) {
		return horizon_store_shortcode_allowed_html();
	}

	$allowed = wp_kses_allowed_html( 'post' );
	foreach ( array( 'a', 'div', 'span', 'p', 'ul', 'li', 'section', 'label', 'button' ) as $tag ) {
		if ( ! isset( $allowed[ $tag ] ) ) {
			$allowed[ $tag ] = array();
		}
		$allowed[ $tag ]['class']        = true;
		$allowed[ $tag ]['id']           = true;
		$allowed[ $tag ]['role']         = true;
		$allowed[ $tag ]['tabindex']     = true;
		$allowed[ $tag ]['aria-label']   = true;
		$allowed[ $tag ]['aria-hidden']  = true;
		$allowed[ $tag ]['aria-pressed'] = true;
		$allowed[ $tag ]['aria-live']    = true;
		$allowed[ $tag ]['aria-atomic']  = true;
		$allowed[ $tag ]['data-*']       = true;
	}

	return array_merge(
		$allowed,
		gradientthemes_fpe_svg_allowed_html(),
		array(
			'form'     => array(
				'action'     => true,
				'method'     => true,
				'class'      => true,
				'id'         => true,
				'novalidate' => true,
				'aria-label' => true,
				'data-*'     => true,
			),
			'fieldset' => array(
				'class'    => true,
				'id'       => true,
				'disabled' => true,
			),
			'legend'   => array(
				'class' => true,
				'id'    => true,
			),
			'select'   => array(
				'name'          => true,
				'id'            => true,
				'class'         => true,
				'multiple'      => true,
				'required'      => true,
				'aria-label'    => true,
				'aria-required' => true,
				'data-*'        => true,
			),
			'option'   => array(
				'value'    => true,
				'selected' => true,
				'disabled' => true,
			),
			'input'    => array(
				'type'          => true,
				'name'          => true,
				'id'            => true,
				'value'         => true,
				'class'         => true,
				'placeholder'   => true,
				'checked'       => true,
				'disabled'      => true,
				'readonly'      => true,
				'required'      => true,
				'autocomplete'  => true,
				'min'           => true,
				'max'           => true,
				'step'          => true,
				'aria-label'    => true,
				'aria-required' => true,
				'data-*'        => true,
			),
			'textarea' => array(
				'name'          => true,
				'id'            => true,
				'class'         => true,
				'rows'          => true,
				'cols'          => true,
				'placeholder'   => true,
				'required'      => true,
				'aria-label'    => true,
				'aria-required' => true,
				'data-*'        => true,
			),
			'button'   => array(
				'type'          => true,
				'name'          => true,
				'value'         => true,
				'class'         => true,
				'id'            => true,
				'disabled'      => true,
				'aria-label'    => true,
				'aria-expanded' => true,
				'aria-controls' => true,
				'aria-pressed'  => true,
				'data-*'        => true,
			),
		)
	);
}

/**
 * Return style dependency array (links to active theme stylesheet when registered).
 *
 * @return array
 */
function gradientthemes_fpe_style_deps() {
	foreach ( array( 'horizon-store-style' ) as $handle ) {
		if ( wp_style_is( $handle, 'registered' ) || wp_style_is( $handle, 'enqueued' ) ) {
			return array( $handle );
		}
	}
	return array();
}

/**
 * Load a section template from the theme override (`template-parts/home/{$slug}.php`)
 * or from the plugin's `templates/{$slug}.php` directory.
 *
 * @param string $slug Template slug (e.g. 'services', 'services-section').
 * @param array  $args Optional arguments passed to the template.
 */
function gradientthemes_fpe_load_template( $slug, $args = array() ) {
	$slug    = sanitize_file_name( $slug );
	$located = locate_template( 'template-parts/home/' . $slug . '.php' );
	if ( ! $located ) {
		$candidate = GRADIENTTHEMES_FPE_DIR . 'templates/' . $slug . '.php';
		if ( file_exists( $candidate ) ) {
			$located = $candidate;
		}
	}
	if ( $located ) {
		load_template( $located, false, $args );
	}
}

/**
 * Check whether the current view uses the "Home Sections" page template.
 *
 * @return bool
 */
function gradientthemes_fpe_is_home_sections_page() {
	if ( is_page_template( 'template-home-sections.php' ) ) {
		return true;
	}
	if ( function_exists( 'horizon_store_is_home_sections_page' ) && horizon_store_is_home_sections_page() ) {
		return true;
	}
	return function_exists( 'terra_botanica_is_home_sections_page' ) && terra_botanica_is_home_sections_page();
}

/**
 * Check whether a Home Section is enabled in the Order Home Sections control.
 *
 * @param string $slug Section slug (e.g. 'services', 'banner-1', 'team', 'testimonials', 'faq').
 * @return bool
 */
function gradientthemes_fpe_is_section_enabled( $slug ) {
	if ( function_exists( 'horizon_store_is_home_section_enabled' ) ) {
		return horizon_store_is_home_section_enabled( $slug );
	}
	if ( function_exists( 'terra_botanica_is_home_section_enabled' ) ) {
		return terra_botanica_is_home_section_enabled( $slug );
	}
	return true;
}

/**
 * Ensure the `tb_home_sections` Customizer panel exists before registering plugin sections.
 *
 * @param WP_Customize_Manager $wpc Customizer manager.
 */
function gradientthemes_fpe_ensure_panel( $wpc ) {
	if ( ! $wpc->get_panel( 'tb_home_sections' ) ) {
		$wpc->add_panel(
			'tb_home_sections',
			array(
				'title'       => esc_html__( 'Home Sections', 'gradientthemes-frontpage-elements' ),
				'description' => esc_html__( 'To display Home Sections on your homepage, create a page, assign the "Home Sections" page template, and select it under Homepage Settings ▸ A static page.', 'gradientthemes-frontpage-elements' ),
				'priority'    => 28,
			)
		);
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_ensure_panel', 15 );

/**
 * Enhance all Customizer range controls with a live value badge and small reset-to-default button.
 */
function gradientthemes_fpe_customizer_range_assets() {
	global $wp_customize;

	$defaults = array();
	if ( $wp_customize instanceof WP_Customize_Manager ) {
		foreach ( $wp_customize->controls() as $control ) {
			if ( 'range' !== $control->type || empty( $control->setting ) ) {
				continue;
			}
			$defaults[ $control->id ] = $control->setting->default;
		}
	}

	wp_enqueue_style(
		'gradientthemes-frontpage-elements-customizer-range',
		GRADIENTTHEMES_FPE_URI . 'assets/css/customizer-range.css',
		array( 'dashicons' ),
		filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/css/customizer-range.css' )
	);
	wp_enqueue_script(
		'gradientthemes-frontpage-elements-customizer-range',
		GRADIENTTHEMES_FPE_URI . 'assets/js/customizer-range.js',
		array( 'jquery', 'customize-controls' ),
		filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/js/customizer-range.js' ),
		true
	);
	wp_localize_script(
		'gradientthemes-frontpage-elements-customizer-range',
		'feRangeConfig',
		array(
			'defaults'   => $defaults,
			'resetLabel' => __( 'Reset to default', 'gradientthemes-frontpage-elements' ),
		)
	);
}
add_action( 'customize_controls_enqueue_scripts', 'gradientthemes_fpe_customizer_range_assets', 30 );

/**
 * Inject Services, Team, Testimonials, and FAQ into the front page sections list
 * in their designated positions.
 *
 * @param array $sections Ordered list of front page section slugs.
 * @return array
 */
function gradientthemes_fpe_filter_home_sections( $sections ) {
	if ( ! is_array( $sections ) ) {
		$sections = array();
	}

	$insert_after = function ( $list, $target, $new_items ) {
		$result   = array();
		$inserted = false;
		foreach ( $list as $item ) {
			$result[] = $item;
			if ( $item === $target ) {
				foreach ( $new_items as $ni ) {
					if ( ! in_array( $ni, $list, true ) ) {
						$result[] = $ni;
					}
				}
				$inserted = true;
			}
		}
		if ( ! $inserted ) {
			foreach ( $new_items as $ni ) {
				if ( ! in_array( $ni, $result, true ) ) {
					$result[] = $ni;
				}
			}
		}
		return $result;
	};

	if ( ! in_array( 'theme-hero', $sections, true ) ) {
		$sections = $insert_after( $sections, 'hero-slider', array( 'theme-hero' ) );
	}
	if ( ! in_array( 'services', $sections, true ) ) {
		$sections = $insert_after( $sections, 'hero-slider', array( 'services' ) );
	}
	if ( ! in_array( 'banner-1', $sections, true ) ) {
		$sections = $insert_after( $sections, 'product-section-1', array( 'banner-1' ) );
	}
	if ( ! in_array( 'banner-2', $sections, true ) ) {
		$sections = $insert_after( $sections, 'shop', array( 'banner-2' ) );
	}
	if ( ! in_array( 'team', $sections, true ) || ! in_array( 'testimonials', $sections, true ) ) {
		$anchor   = in_array( 'product-section-3', $sections, true ) ? 'product-section-3' : 'banner-2';
		$sections = $insert_after( $sections, $anchor, array( 'cta', 'team', 'testimonials' ) );
	}
	if ( ! in_array( 'cta', $sections, true ) ) {
		$idx = array_search( 'team', $sections, true );
		if ( false !== $idx ) {
			array_splice( $sections, (int) $idx, 0, array( 'cta' ) );
		} else {
			$sections[] = 'cta';
		}
	}
	if ( ! in_array( 'faq', $sections, true ) ) {
		$sections = $insert_after( $sections, 'blog', array( 'faq' ) );
	}

	return $sections;
}
add_filter( 'horizon_store_home_sections', 'gradientthemes_fpe_filter_home_sections', 10 );
add_filter( 'terra_botanica_home_sections', 'gradientthemes_fpe_filter_home_sections', 10 );

/**
 * Register plugin sections in the theme's Order Home Sections registry (slug => label).
 *
 * @param array $sections Associative array of slug => label.
 * @return array
 */
function gradientthemes_fpe_filter_home_sections_registry( $sections ) {
	if ( ! is_array( $sections ) ) {
		$sections = array();
	}

	$insert_after = function ( $map, $target, $new_entries ) {
		$result   = array();
		$inserted = false;
		foreach ( $map as $key => $label ) {
			$result[ $key ] = $label;
			if ( $key === $target ) {
				foreach ( $new_entries as $nk => $nl ) {
					if ( ! array_key_exists( $nk, $map ) ) {
						$result[ $nk ] = $nl;
					}
				}
				$inserted = true;
			}
		}
		if ( ! $inserted ) {
			foreach ( $new_entries as $nk => $nl ) {
				if ( ! array_key_exists( $nk, $result ) ) {
					$result[ $nk ] = $nl;
				}
			}
		}
		return $result;
	};

	if ( ! array_key_exists( 'theme-hero', $sections ) ) {
		$sections = $insert_after( $sections, 'hero-slider', array( 'theme-hero' => __( 'Hero Section', 'gradientthemes-frontpage-elements' ) ) );
	}
	if ( ! array_key_exists( 'services', $sections ) ) {
		$sections = $insert_after( $sections, 'hero-slider', array( 'services' => __( 'Services (Store Benefits)', 'gradientthemes-frontpage-elements' ) ) );
	}
	if ( ! array_key_exists( 'banner-1', $sections ) ) {
		$sections = $insert_after( $sections, 'product-section-1', array( 'banner-1' => __( 'Banner 1', 'gradientthemes-frontpage-elements' ) ) );
	}
	if ( ! array_key_exists( 'banner-2', $sections ) ) {
		$sections = $insert_after( $sections, 'shop', array( 'banner-2' => __( 'Banner 2', 'gradientthemes-frontpage-elements' ) ) );
	}
	if ( ! array_key_exists( 'team', $sections ) || ! array_key_exists( 'testimonials', $sections ) ) {
		$anchor   = array_key_exists( 'product-section-3', $sections ) ? 'product-section-3' : 'banner-2';
		$sections = $insert_after(
			$sections,
			$anchor,
			array(
				'cta'          => __( 'Call-to-Action (CTA)', 'gradientthemes-frontpage-elements' ),
				'team'         => __( 'Our Team', 'gradientthemes-frontpage-elements' ),
				'testimonials' => __( 'Testimonials', 'gradientthemes-frontpage-elements' ),
			)
		);
	}
	if ( ! array_key_exists( 'cta', $sections ) ) {
		$rebuilt = array();
		$placed  = false;
		foreach ( $sections as $key => $label ) {
			if ( 'team' === $key && ! $placed ) {
				$rebuilt['cta'] = __( 'Call-to-Action (CTA)', 'gradientthemes-frontpage-elements' );
				$placed         = true;
			}
			$rebuilt[ $key ] = $label;
		}
		if ( ! $placed ) {
			$rebuilt['cta'] = __( 'Call-to-Action (CTA)', 'gradientthemes-frontpage-elements' );
		}
		$sections = $rebuilt;
	}
	if ( ! array_key_exists( 'faq', $sections ) ) {
		$sections = $insert_after( $sections, 'blog', array( 'faq' => __( 'FAQ (Questions & Answers)', 'gradientthemes-frontpage-elements' ) ) );
	}

	return $sections;
}
add_filter( 'horizon_store_home_sections_registry', 'gradientthemes_fpe_filter_home_sections_registry', 10 );
add_filter( 'terra_botanica_home_sections_registry', 'gradientthemes_fpe_filter_home_sections_registry', 10 );

/**
 * Render callbacks for theme front-page section hooks.
 */
function gradientthemes_fpe_render_banner1_template() {
	gradientthemes_fpe_load_template( 'banner', array( 'key' => 'banner1' ) );
}
add_action( 'horizon_store_home_section_banner-1', 'gradientthemes_fpe_render_banner1_template' );
add_action( 'terra_botanica_home_section_banner-1', 'gradientthemes_fpe_render_banner1_template' );

function gradientthemes_fpe_render_banner2_template() {
	gradientthemes_fpe_load_template( 'banner', array( 'key' => 'banner2' ) );
}
add_action( 'horizon_store_home_section_banner-2', 'gradientthemes_fpe_render_banner2_template' );
add_action( 'terra_botanica_home_section_banner-2', 'gradientthemes_fpe_render_banner2_template' );

function gradientthemes_fpe_render_services_template() {
	gradientthemes_fpe_load_template( 'services' );
}
add_action( 'horizon_store_home_section_services', 'gradientthemes_fpe_render_services_template' );
add_action( 'terra_botanica_home_section_services', 'gradientthemes_fpe_render_services_template' );

function gradientthemes_fpe_render_team_template() {
	gradientthemes_fpe_load_template( 'team' );
}
add_action( 'horizon_store_home_section_team', 'gradientthemes_fpe_render_team_template' );
add_action( 'terra_botanica_home_section_team', 'gradientthemes_fpe_render_team_template' );

function gradientthemes_fpe_render_testimonials_template() {
	gradientthemes_fpe_load_template( 'testimonials' );
}
add_action( 'horizon_store_home_section_testimonials', 'gradientthemes_fpe_render_testimonials_template' );
add_action( 'terra_botanica_home_section_testimonials', 'gradientthemes_fpe_render_testimonials_template' );

function gradientthemes_fpe_render_faq_template() {
	gradientthemes_fpe_load_template( 'faq' );
}
add_action( 'horizon_store_home_section_faq', 'gradientthemes_fpe_render_faq_template' );
add_action( 'terra_botanica_home_section_faq', 'gradientthemes_fpe_render_faq_template' );

function gradientthemes_fpe_render_cta_template() {
	gradientthemes_fpe_load_template( 'cta' );
}
add_action( 'horizon_store_home_section_cta', 'gradientthemes_fpe_render_cta_template' );
add_action( 'terra_botanica_home_section_cta', 'gradientthemes_fpe_render_cta_template' );

function gradientthemes_fpe_render_theme_hero_template() {
	gradientthemes_fpe_load_template( 'theme-hero' );
}
add_action( 'horizon_store_home_section_theme-hero', 'gradientthemes_fpe_render_theme_hero_template' );
add_action( 'terra_botanica_home_section_theme-hero', 'gradientthemes_fpe_render_theme_hero_template' );

/**
 * Shortcodes so sections can also be placed on any page.
 */
function gradientthemes_fpe_register_shortcodes() {
	$map = array(
		'gradientthemes_fpe_services'     => 'services',
		'gradientthemes_fpe_team'         => 'team',
		'gradientthemes_fpe_testimonials' => 'testimonials',
		'gradientthemes_fpe_faq'          => 'faq',
		'gradientthemes_fpe_cta'          => 'cta',
		'gradientthemes_fpe_theme_hero'   => 'theme-hero',
	);
	foreach ( $map as $tag => $slug ) {
		add_shortcode(
			$tag,
			function ( $atts = array() ) use ( $slug ) {
				$args = array( 'shortcode' => true );
				if ( in_array( $slug, array( 'theme-hero', 'cta' ), true ) && is_array( $atts ) ) {
					foreach ( array( 'layout', 'align' ) as $attr ) {
						if ( ! empty( $atts[ $attr ] ) ) {
							$args[ $attr ] = sanitize_key( $atts[ $attr ] );
						}
					}
				}
				ob_start();
				gradientthemes_fpe_load_template( $slug, $args );
				return ob_get_clean();
			}
		);
	}
}
add_action( 'init', 'gradientthemes_fpe_register_shortcodes' );

/**
 * Ensure a page using the "Home Sections" template is set as the static homepage.
 */
function gradientthemes_fpe_ensure_home_page() {
	$template_slug = 'template-home-sections.php';

	// Only configure the homepage if the active theme provides the Home Sections template.
	if ( ! locate_template( $template_slug ) ) {
		return;
	}

	$show_on_front = get_option( 'show_on_front' );
	$front_page_id = absint( get_option( 'page_on_front' ) );

	if ( 'page' === $show_on_front && $front_page_id > 0 ) {
		$front_page = get_post( $front_page_id );
		if ( $front_page && 'publish' === $front_page->post_status && $template_slug === get_page_template_slug( $front_page_id ) ) {
			return;
		}
	}

	$existing = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'meta_key'       => '_wp_page_template',
			'meta_value'     => $template_slug,
		)
	);

	if ( ! empty( $existing ) ) {
		$target_page_id = (int) $existing[0];
	} else {
		$created = wp_insert_post(
			array(
				'post_title'   => __( 'Home', 'gradientthemes-frontpage-elements' ),
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '',
				'meta_input'   => array(
					'_wp_page_template' => $template_slug,
				),
			),
			true
		);
		$target_page_id = is_wp_error( $created ) ? 0 : (int) $created;
	}

	if ( $target_page_id > 0 ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $target_page_id );
	}
}

/**
 * Ensure the built-in Wishlist and Compare pages exist when the active theme provides their templates.
 */
function gradientthemes_fpe_ensure_wc_pages() {
	$pages = array(
		array(
			'slug'    => 'wishlist',
			'title'   => __( 'Wishlist', 'gradientthemes-frontpage-elements' ),
			'content' => '[gradientthemes_fpe_wishlist]',
		),
		array(
			'slug'    => 'compare',
			'title'   => __( 'Compare', 'gradientthemes-frontpage-elements' ),
			'content' => '[gradientthemes_fpe_compare]',
		),
	);

	foreach ( $pages as $config ) {
		$existing_by_slug = get_page_by_path( $config['slug'] );
		if ( $existing_by_slug && 'publish' === $existing_by_slug->post_status ) {
			continue;
		}

		wp_insert_post(
			array(
				'post_title'   => $config['title'],
				'post_name'    => $config['slug'],
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => $config['content'],
			),
			true
		);
	}

	update_option( 'gradientthemes_fpe_wc_pages_seeded', get_stylesheet() );
}

/**
 * On plugin activation, ensure the Home Sections, Wishlist, and Compare pages exist
 * and queue a one-time redirect to the Demo Import page.
 *
 * @param bool $network_wide Whether the plugin is being activated network-wide.
 */
function gradientthemes_fpe_activate( $network_wide = false ) {
	gradientthemes_fpe_ensure_home_page();
	gradientthemes_fpe_ensure_wc_pages();
	if ( function_exists( 'gradientthemes_fpe_maybe_create_subscribers_table' ) ) {
		gradientthemes_fpe_maybe_create_subscribers_table();
	}

	if ( ! $network_wide && ! wp_doing_ajax() && ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		set_transient( 'gradientthemes_fpe_activation_redirect', 1, 60 );
	}
}
register_activation_hook( __FILE__, 'gradientthemes_fpe_activate' );

/**
 * Return the Demo Import admin screen URL.
 *
 * @return string
 */
function gradientthemes_fpe_get_demo_import_url() {
	return admin_url( 'themes.php?page=gradientthemes-fpe-demos' );
}

/**
 * Determine whether the current request is a non-interactive context that should never redirect.
 *
 * @return bool
 */
function gradientthemes_fpe_is_non_redirect_request() {
	return wp_doing_ajax()
		|| wp_doing_cron()
		|| is_network_admin()
		|| ( defined( 'WP_CLI' ) && WP_CLI )
		|| ( defined( 'REST_REQUEST' ) && REST_REQUEST );
}

/**
 * Redirect to Appearance > Demo Import once after single-site plugin activation.
 */
function gradientthemes_fpe_maybe_redirect_after_activation() {
	if ( gradientthemes_fpe_is_non_redirect_request() || ! current_user_can( 'import' ) ) {
		return;
	}

	if ( ! get_transient( 'gradientthemes_fpe_activation_redirect' ) ) {
		return;
	}

	delete_transient( 'gradientthemes_fpe_activation_redirect' );

	if ( isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	if ( isset( $_GET['page'] ) && 'gradientthemes-fpe-demos' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	wp_safe_redirect( gradientthemes_fpe_get_demo_import_url() );
	exit;
}
add_action( 'admin_init', 'gradientthemes_fpe_maybe_redirect_after_activation', 1 );

/**
 * Handle immediate redirect when activated via TGMPA (Appearance > Install Plugins),
 * which activates plugins inline during page render without issuing an HTTP redirect.
 *
 * @param string $plugin       Activated plugin basename.
 * @param bool   $network_wide Whether the plugin was activated network-wide.
 */
function gradientthemes_fpe_redirect_after_tgmpa_activation( $plugin, $network_wide = false ) {
	if ( plugin_basename( __FILE__ ) !== $plugin || $network_wide ) {
		return;
	}

	if ( gradientthemes_fpe_is_non_redirect_request() || ! current_user_can( 'import' ) ) {
		return;
	}

	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'tgmpa-install-plugins' !== $page ) {
		return;
	}

	$is_single_activate = isset( $_GET['tgmpa-activate'] ) && 'activate-plugin' === sanitize_key( wp_unslash( $_GET['tgmpa-activate'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$is_single_install  = isset( $_GET['tgmpa-install'] ) && 'install-plugin' === sanitize_key( wp_unslash( $_GET['tgmpa-install'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $is_single_activate && ! $is_single_install ) {
		return;
	}

	delete_transient( 'gradientthemes_fpe_activation_redirect' );

	$demo_url = gradientthemes_fpe_get_demo_import_url();

	if ( ! headers_sent() ) {
		wp_safe_redirect( $demo_url );
		exit;
	}

	$print_redirect = static function () use ( $demo_url ) {
		wp_print_inline_script_tag( 'window.location.replace(' . wp_json_encode( esc_url_raw( $demo_url ) ) . ');' );
	};

	if ( did_action( 'admin_footer' ) ) {
		$print_redirect();
	} else {
		add_action( 'admin_footer', $print_redirect, 99 );
	}
}
add_action( 'activated_plugin', 'gradientthemes_fpe_redirect_after_tgmpa_activation', 99, 2 );

/**
 * Also ensure Wishlist and Compare pages exist when switching to a compatible theme
 * or on the first admin load after updating the plugin.
 */
function gradientthemes_fpe_maybe_ensure_wc_pages() {
	if ( ! is_admin() || ! current_user_can( 'publish_pages' ) ) {
		return;
	}

	$stylesheet = get_stylesheet();
	if ( get_option( 'gradientthemes_fpe_wc_pages_seeded' ) === $stylesheet ) {
		return;
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	gradientthemes_fpe_ensure_wc_pages();
}
add_action( 'admin_init', 'gradientthemes_fpe_maybe_ensure_wc_pages' );
add_action( 'after_switch_theme', 'gradientthemes_fpe_ensure_wc_pages' );

/**
 * Return active YITH Wishlist / Compare plugin basenames.
 *
 * @return array<string, string> Map of plugin file => display label.
 */
function gradientthemes_fpe_get_active_yith_plugins() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$candidates = array(
		'yith-woocommerce-wishlist/init.php'         => __( 'YITH WooCommerce Wishlist', 'gradientthemes-frontpage-elements' ),
		'yith-woocommerce-wishlist-premium/init.php' => __( 'YITH WooCommerce Wishlist Premium', 'gradientthemes-frontpage-elements' ),
		'yith-woocommerce-compare/init.php'          => __( 'YITH WooCommerce Compare', 'gradientthemes-frontpage-elements' ),
		'yith-woocommerce-compare-premium/init.php'  => __( 'YITH WooCommerce Compare Premium', 'gradientthemes-frontpage-elements' ),
	);

	$active = array();
	foreach ( $candidates as $file => $label ) {
		if ( is_plugin_active( $file ) ) {
			$active[ $file ] = $label;
		}
	}

	return $active;
}

/**
 * One-time dismissible admin notice informing the site administrator that YITH Wishlist &
 * YITH Compare can be managed on the Plugins screen since built-in Wishlist & Compare are active.
 */
function gradientthemes_fpe_yith_migration_admin_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	if ( get_option( 'gradientthemes_fpe_yith_migration_notice_dismissed' ) ) {
		return;
	}

	$active_yith = gradientthemes_fpe_get_active_yith_plugins();
	if ( empty( $active_yith ) ) {
		return;
	}

	$theme_name   = wp_get_theme()->get( 'Name' );
	$dismiss_url  = wp_nonce_url(
		add_query_arg( 'gradientthemes_fpe_dismiss_yith_notice', '1' ),
		'gradientthemes_fpe_dismiss_yith_notice'
	);
	$plugin_names = implode( ', ', array_values( $active_yith ) );
	?>
	<div class="notice notice-info is-dismissible">
		<p>
			<strong>
				<?php
				printf(
					/* translators: %s: active theme name */
					esc_html__( '%s — Built-in Wishlist & Compare Active:', 'gradientthemes-frontpage-elements' ),
					esc_html( $theme_name )
				);
				?>
			</strong>
			<?php
			printf(
				/* translators: %s: comma-separated list of active YITH plugin names */
				esc_html__( 'Lightweight Wishlist and Compare features are already active. Active plugin(s) detected: %s. You can deactivate them from the Plugins screen if you prefer not to run duplicates.', 'gradientthemes-frontpage-elements' ),
				esc_html( $plugin_names )
			);
			?>
		</p>
		<p>
			<a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>" class="button button-primary"><?php echo esc_html__( 'Go to Plugins', 'gradientthemes-frontpage-elements' ); ?></a>
			<a href="<?php echo esc_url( $dismiss_url ); ?>" class="button-link" style="margin-left:10px;"><?php echo esc_html__( 'Dismiss Notice', 'gradientthemes-frontpage-elements' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'gradientthemes_fpe_yith_migration_admin_notice' );

/**
 * Handle dismissal of the YITH Wishlist / Compare notice.
 */
function gradientthemes_fpe_handle_yith_notice_dismiss() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	if ( ! empty( $_GET['gradientthemes_fpe_dismiss_yith_notice'] ) ) {
		check_admin_referer( 'gradientthemes_fpe_dismiss_yith_notice' );
		update_option( 'gradientthemes_fpe_yith_migration_notice_dismissed', 1 );
		wp_safe_redirect( remove_query_arg( array( 'gradientthemes_fpe_dismiss_yith_notice', '_wpnonce' ) ) );
		exit;
	}
}
add_action( 'admin_init', 'gradientthemes_fpe_handle_yith_notice_dismiss' );

/**
 * Load section modules.
 */
require_once GRADIENTTHEMES_FPE_DIR . 'inc/home-hero-banners.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/home-theme-hero.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/home-services.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/home-team.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/home-testimonials.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/home-faq.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/home-cta.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/hero-slide-meta.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/newsletter-subscribers.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/top-sales-banner.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/wishlist.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/compare.php';
require_once GRADIENTTHEMES_FPE_DIR . 'inc/social-share.php';

/**
 * Load WooCommerce Product Page options after all plugins (including WooCommerce) are loaded.
 */
function gradientthemes_fpe_load_woo_modules() {
	if ( class_exists( 'WooCommerce' ) ) {
		require_once GRADIENTTHEMES_FPE_DIR . 'inc/product-page.php';
	}
}
add_action( 'plugins_loaded', 'gradientthemes_fpe_load_woo_modules', 20 );

if ( is_admin() ) {
	require_once GRADIENTTHEMES_FPE_DIR . 'inc/demo-installer.php';
}
