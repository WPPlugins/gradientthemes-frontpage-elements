<?php
/**
 * Gradient Front Page Elements - Top Sales Banner with Countdown Timer.
 *
 * Renders a minimalist, full-width promotional bar with a live countdown timer
 * above the site header, controlled via a dedicated "Top Sales Banner" Customizer panel.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check whether the Pro plugin/features are active.
 *
 * @return bool
 */
function gradientthemes_fpe_sb_is_pro_active() {
	return true;
}

/**
 * Calculate relative WCAG luminance (0.0 dark to 1.0 light) for a hex color.
 *
 * @param string $hex Hex color string.
 * @return float
 */
function gradientthemes_fpe_sb_hex_luminance( $hex ) {
	$hex = ltrim( trim( (string) $hex ), '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
		return 0.0;
	}
	$channels = array(
		hexdec( substr( $hex, 0, 2 ) ) / 255,
		hexdec( substr( $hex, 2, 2 ) ) / 255,
		hexdec( substr( $hex, 4, 2 ) ) / 255,
	);
	$linear = array();
	foreach ( $channels as $c ) {
		$linear[] = ( $c <= 0.03928 ) ? ( $c / 12.92 ) : pow( ( $c + 0.055 ) / 1.055, 2.4 );
	}
	return ( 0.2126 * $linear[0] ) + ( 0.7152 * $linear[1] ) + ( 0.0722 * $linear[2] );
}

/**
 * Determine whether a hex color is light.
 *
 * @param string $hex Hex color string.
 * @return bool
 */
function gradientthemes_fpe_sb_is_light_color( $hex ) {
	return gradientthemes_fpe_sb_hex_luminance( $hex ) > 0.45;
}

/**
 * Return a high-contrast text color (#141414 or #FFFFFF) for a given background hex.
 *
 * @param string $bg_hex Background hex color.
 * @return string
 */
function gradientthemes_fpe_sb_contrast_text( $bg_hex ) {
	return gradientthemes_fpe_sb_is_light_color( $bg_hex ) ? '#141414' : '#FFFFFF';
}

/**
 * Compute WCAG contrast ratio between two hex colors.
 *
 * @param string $hex_a First hex color.
 * @param string $hex_b Second hex color.
 * @return float
 */
function gradientthemes_fpe_sb_contrast_ratio( $hex_a, $hex_b ) {
	$l1 = gradientthemes_fpe_sb_hex_luminance( $hex_a );
	$l2 = gradientthemes_fpe_sb_hex_luminance( $hex_b );
	$hi = max( $l1, $l2 );
	$lo = min( $l1, $l2 );
	return ( $hi + 0.05 ) / ( $lo + 0.05 );
}

/**
 * Resolve an active Horizon Store color token respecting the selected Color Profile and Pro state.
 *
 * @param string $mod_key  Theme mod key (e.g. 'tb_primary_color').
 * @param string $fallback Fallback hex color.
 * @param bool   $pro_only Whether the individual picker is Pro-gated in the theme.
 * @return string
 */
function gradientthemes_fpe_sb_resolve_theme_color( $mod_key, $fallback, $pro_only = false ) {
	$profile_key  = 'electro_volt';
	$profile_cols = array();

	if ( function_exists( 'horizon_store_color_profiles' ) ) {
		$profiles = horizon_store_color_profiles();
		$raw_key  = function_exists( 'horizon_store_get_option' )
			? horizon_store_get_option( 'tb_color_profile', 'electro_volt' )
			: get_theme_mod( 'tb_color_profile', 'electro_volt' );
		if ( function_exists( 'horizon_store_sanitize_color_profile' ) ) {
			$profile_key = horizon_store_sanitize_color_profile( $raw_key );
		} elseif ( is_string( $raw_key ) && isset( $profiles[ $raw_key ] ) ) {
			$profile_key = $raw_key;
		}
		if ( isset( $profiles[ $profile_key ]['colors'] ) && is_array( $profiles[ $profile_key ]['colors'] ) ) {
			$profile_cols = $profiles[ $profile_key ]['colors'];
		}
	}

	$base_default    = function_exists( 'horizon_store_get_default' ) ? horizon_store_get_default( $mod_key, $fallback ) : $fallback;
	$base_default    = sanitize_hex_color( $base_default ) ?: $fallback;
	$profile_default = ! empty( $profile_cols[ $mod_key ] ) ? $profile_cols[ $mod_key ] : $base_default;
	$profile_default = sanitize_hex_color( $profile_default ) ?: $fallback;

	$saved = get_theme_mod( $mod_key, '' );
	if ( '' !== $saved ) {
		$clean = sanitize_hex_color( $saved );
		if ( $clean ) {
			if ( 'botanical' !== $profile_key && 0 === strcasecmp( $clean, $base_default ) ) {
				return $profile_default;
			}
			return $clean;
		}
	}

	return $profile_default;
}

/**
 * Default settings for the Top Sales Banner (stored as theme_mods with prefix "fe_sb_").
 *
 * @return array
 */
function gradientthemes_fpe_sb_defaults() {
	$default_end = wp_date( 'Y-m-d\TH:i', time() + ( 7 * DAY_IN_SECONDS ), wp_timezone() );

	$theme_primary   = gradientthemes_fpe_sb_resolve_theme_color( 'tb_primary_color', '#83b834', true );
	$theme_secondary = gradientthemes_fpe_sb_resolve_theme_color( 'tb_secondary_color', '#C66D51', true );
	$theme_footer_bg = gradientthemes_fpe_sb_resolve_theme_color( 'tb_footer_bg_color', '#2E2925', true );
	$theme_header_bg = gradientthemes_fpe_sb_resolve_theme_color( 'tb_header_bg_color', '#FCFAF7', false );
	$theme_text      = gradientthemes_fpe_sb_resolve_theme_color( 'tb_text_color', '#3A322B', false );

	// Prefer a dark theme surface for the announcement bar so light text & timer badges always read cleanly.
	if ( ! gradientthemes_fpe_sb_is_light_color( $theme_footer_bg ) ) {
		$banner_bg = $theme_footer_bg;
	} elseif ( ! gradientthemes_fpe_sb_is_light_color( $theme_header_bg ) ) {
		$banner_bg = $theme_header_bg;
	} elseif ( ! gradientthemes_fpe_sb_is_light_color( $theme_text ) ) {
		$banner_bg = $theme_text;
	} else {
		$banner_bg = '#2E2925';
	}

	$defaults = array(
		'enable'            => false,
		'promo_text'        => __( 'Black Friday Sale – up to 50% off', 'gradientthemes-frontpage-elements' ),
		'cta_text'          => __( 'Shop Now', 'gradientthemes-frontpage-elements' ),
		'cta_url'           => '',
		'cta_new_tab'       => false,
		'end_datetime'      => $default_end,
		'expiry_action'     => 'hide',
		'expired_message'   => __( 'This offer has ended. Stay tuned for our next sale!', 'gradientthemes-frontpage-elements' ),
		'bg_color'          => $banner_bg,
		'text_color'        => gradientthemes_fpe_sb_contrast_text( $banner_bg ),
		'btn_bg_color'      => $theme_primary,
		'btn_text_color'    => gradientthemes_fpe_sb_contrast_text( $theme_primary ),
		'timer_bg_color'    => $theme_secondary,
		'font_size_desktop' => 14,
		'font_size_mobile'  => 12,
		'height_desktop'    => 46,
		'height_mobile'     => 64,
		'display_on'        => 'all',
		'sticky'            => false,
		'dismissible'       => true,
		'cookie_hours'      => 24,
		'show_labels'       => true,
	);

	return $defaults;
}

/**
 * Retrieve a Top Sales Banner setting with its default fallback.
 *
 * @param string $key Setting key without the "fe_sb_" prefix.
 * @return mixed
 */
function gradientthemes_fpe_sb_get( $key ) {
	$defaults = gradientthemes_fpe_sb_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return get_theme_mod( 'fe_sb_' . $key, $default );
}

/**
 * Sanitize datetime-local input (YYYY-MM-DDTHH:MM).
 *
 * @param mixed $value Raw datetime string.
 * @return string
 */
function gradientthemes_fpe_sb_sanitize_datetime( $value ) {
	$value = trim( sanitize_text_field( (string) $value ) );
	if ( '' === $value ) {
		return '';
	}
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $value ) ) {
		return substr( $value, 0, 16 );
	}
	return '';
}

/**
 * Sanitize bounded integer values.
 *
 * @param mixed $value Raw number.
 * @param int   $min   Minimum value.
 * @param int   $max   Maximum value.
 * @param int   $fallback Default value.
 * @return int
 */
function gradientthemes_fpe_sb_clamp_int( $value, $min, $max, $fallback ) {
	if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
		return (int) $fallback;
	}
	$int = (int) round( (float) $value );
	return max( (int) $min, min( (int) $max, $int ) );
}

/**
 * Sanitize desktop font size (11-22px).
 *
 * @param mixed $value Raw value.
 * @return int
 */
function gradientthemes_fpe_sb_sanitize_font_desktop( $value ) {
	return gradientthemes_fpe_sb_clamp_int( $value, 11, 22, 14 );
}

/**
 * Sanitize mobile font size (10-18px).
 *
 * @param mixed $value Raw value.
 * @return int
 */
function gradientthemes_fpe_sb_sanitize_font_mobile( $value ) {
	return gradientthemes_fpe_sb_clamp_int( $value, 10, 18, 12 );
}

/**
 * Sanitize desktop bar height (34-96px).
 *
 * @param mixed $value Raw value.
 * @return int
 */
function gradientthemes_fpe_sb_sanitize_height_desktop( $value ) {
	return gradientthemes_fpe_sb_clamp_int( $value, 34, 96, 46 );
}

/**
 * Sanitize mobile bar height (40-120px).
 *
 * @param mixed $value Raw value.
 * @return int
 */
function gradientthemes_fpe_sb_sanitize_height_mobile( $value ) {
	return gradientthemes_fpe_sb_clamp_int( $value, 40, 120, 64 );
}

/**
 * Sanitize cookie duration in hours (1-720).
 *
 * @param mixed $value Raw value.
 * @return int
 */
function gradientthemes_fpe_sb_sanitize_cookie_hours( $value ) {
	return gradientthemes_fpe_sb_clamp_int( $value, 1, 720, 24 );
}

/**
 * Active callback: show expired message field only when expiry_action is "message".
 *
 * @return bool
 */
function gradientthemes_fpe_sb_is_expired_message_active() {
	return 'message' === gradientthemes_fpe_sb_get( 'expiry_action' );
}

/**
 * Active callback: show cookie duration field only when dismissible is enabled.
 *
 * @return bool
 */
function gradientthemes_fpe_sb_is_dismissible_active() {
	return (bool) gradientthemes_fpe_sb_get( 'dismissible' );
}

/**
 * Convert the configured end datetime string (in WordPress site timezone) into a UTC Unix timestamp.
 *
 * @param string $datetime_local Datetime string in Y-m-d\TH:i format.
 * @return int Unix timestamp (seconds), or 0 if invalid/empty.
 */
function gradientthemes_fpe_sb_get_end_timestamp( $datetime_local = null ) {
	if ( null === $datetime_local ) {
		$datetime_local = gradientthemes_fpe_sb_get( 'end_datetime' );
	}
	$datetime_local = gradientthemes_fpe_sb_sanitize_datetime( $datetime_local );
	if ( '' === $datetime_local ) {
		return 0;
	}

	try {
		$dt = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $datetime_local, wp_timezone() );
		if ( false === $dt ) {
			return 0;
		}
		return (int) $dt->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

/**
 * Determine whether the Top Sales Banner should be rendered on the current request.
 *
 * Note: Does NOT inspect cookies in PHP so full-page caching remains intact.
 * Dismissal state is handled purely on the client side in JS.
 *
 * @return bool
 */
function gradientthemes_fpe_sb_should_display() {
	if ( ! gradientthemes_fpe_sb_is_pro_active() ) {
		return false;
	}

	if ( ! gradientthemes_fpe_sb_get( 'enable' ) ) {
		return false;
	}

	$display_on = gradientthemes_fpe_sb_get( 'display_on' );

	if ( 'home' === $display_on ) {
		if ( ! is_front_page() && ! is_home() ) {
			return false;
		}
	} elseif ( 'shop' === $display_on ) {
		$is_woo_page = false;
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$is_woo_page = true;
		} elseif ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
			$is_woo_page = true;
		} elseif ( function_exists( 'is_product' ) && is_product() ) {
			$is_woo_page = true;
		}
		if ( ! $is_woo_page ) {
			return false;
		}
	}

	// If already expired on initial render and expiry action is "hide", skip on frontend (keep in Customizer preview).
	if ( ! is_customize_preview() ) {
		$end_ts = gradientthemes_fpe_sb_get_end_timestamp();
		if ( $end_ts > 0 && time() >= $end_ts && 'hide' === gradientthemes_fpe_sb_get( 'expiry_action' ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Register the "Top Sales Banner" Customizer panel, sections, settings, and selective refresh.
 *
 * @param WP_Customize_Manager $wpc Customizer manager instance.
 */
function gradientthemes_fpe_sb_customize_register( $wpc ) {
	if ( ! gradientthemes_fpe_sb_is_pro_active() ) {
		return;
	}

	$defaults = gradientthemes_fpe_sb_defaults();
	$tz_label = wp_timezone_string();

	$wpc->add_panel(
		'fe_sales_banner_panel',
		array(
			'title'       => esc_html__( 'Top Sales Banner', 'gradientthemes-frontpage-elements' ),
			'description' => esc_html__( 'Configure a full-width promotional bar with a live countdown timer above the site header.', 'gradientthemes-frontpage-elements' ),
			'priority'    => 25,
		)
	);

	// -------------------------------------------------------------------------
	// Section 1: Content & Countdown
	// -------------------------------------------------------------------------
	$wpc->add_section(
		'fe_sb_content_section',
		array(
			'title'    => esc_html__( 'Content & Countdown', 'gradientthemes-frontpage-elements' ),
			'panel'    => 'fe_sales_banner_panel',
			'priority' => 10,
		)
	);

	// Enable/Disable.
	$wpc->add_setting(
		'fe_sb_enable',
		array(
			'default'           => $defaults['enable'],
			'sanitize_callback' => 'gradientthemes_fpe_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_enable',
		array(
			'label'   => esc_html__( 'Enable Top Sales Banner', 'gradientthemes-frontpage-elements' ),
			'section' => 'fe_sb_content_section',
			'type'    => 'checkbox',
		)
	);

	// Promo text.
	$wpc->add_setting(
		'fe_sb_promo_text',
		array(
			'default'           => $defaults['promo_text'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_promo_text',
		array(
			'label'   => esc_html__( 'Promo Text', 'gradientthemes-frontpage-elements' ),
			'section' => 'fe_sb_content_section',
			'type'    => 'text',
		)
	);

	// End date & time.
	$wpc->add_setting(
		'fe_sb_end_datetime',
		array(
			'default'           => $defaults['end_datetime'],
			'sanitize_callback' => 'gradientthemes_fpe_sb_sanitize_datetime',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_end_datetime',
		array(
			'label'       => esc_html__( 'End Date & Time', 'gradientthemes-frontpage-elements' ),
			'description' => sprintf(
				/* translators: %s: WordPress site timezone string. */
				esc_html__( 'Uses WordPress site timezone (%s). Leave empty to hide the countdown.', 'gradientthemes-frontpage-elements' ),
				esc_html( $tz_label )
			),
			'section'     => 'fe_sb_content_section',
			'type'        => 'datetime-local',
		)
	);

	// Countdown labels toggle.
	$wpc->add_setting(
		'fe_sb_show_labels',
		array(
			'default'           => $defaults['show_labels'],
			'sanitize_callback' => 'gradientthemes_fpe_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_show_labels',
		array(
			'label'   => esc_html__( 'Show Countdown Labels (Days / Hrs / Min / Sec)', 'gradientthemes-frontpage-elements' ),
			'section' => 'fe_sb_content_section',
			'type'    => 'checkbox',
		)
	);

	// Expiry behavior.
	$wpc->add_setting(
		'fe_sb_expiry_action',
		array(
			'default'           => $defaults['expiry_action'],
			'sanitize_callback' => 'gradientthemes_fpe_sanitize_select',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_expiry_action',
		array(
			'label'   => esc_html__( 'After Expiry', 'gradientthemes-frontpage-elements' ),
			'section' => 'fe_sb_content_section',
			'type'    => 'select',
			'choices' => array(
				'hide'    => esc_html__( 'Hide banner', 'gradientthemes-frontpage-elements' ),
				'message' => esc_html__( 'Show custom expired message', 'gradientthemes-frontpage-elements' ),
			),
		)
	);

	// Expired message.
	$wpc->add_setting(
		'fe_sb_expired_message',
		array(
			'default'           => $defaults['expired_message'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_expired_message',
		array(
			'label'           => esc_html__( 'Expired Message', 'gradientthemes-frontpage-elements' ),
			'section'         => 'fe_sb_content_section',
			'type'            => 'text',
			'active_callback' => 'gradientthemes_fpe_sb_is_expired_message_active',
		)
	);

	// CTA button text.
	$wpc->add_setting(
		'fe_sb_cta_text',
		array(
			'default'           => $defaults['cta_text'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_cta_text',
		array(
			'label'       => esc_html__( 'CTA Button Text', 'gradientthemes-frontpage-elements' ),
			'description' => esc_html__( 'Leave empty to hide the button.', 'gradientthemes-frontpage-elements' ),
			'section'     => 'fe_sb_content_section',
			'type'        => 'text',
		)
	);

	// CTA button URL.
	$wpc->add_setting(
		'fe_sb_cta_url',
		array(
			'default'           => $defaults['cta_url'],
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_cta_url',
		array(
			'label'   => esc_html__( 'CTA Button URL', 'gradientthemes-frontpage-elements' ),
			'section' => 'fe_sb_content_section',
			'type'    => 'url',
		)
	);

	// CTA open in new tab.
	$wpc->add_setting(
		'fe_sb_cta_new_tab',
		array(
			'default'           => $defaults['cta_new_tab'],
			'sanitize_callback' => 'gradientthemes_fpe_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_cta_new_tab',
		array(
			'label'   => esc_html__( 'Open CTA Link in New Tab', 'gradientthemes-frontpage-elements' ),
			'section' => 'fe_sb_content_section',
			'type'    => 'checkbox',
		)
	);

	// -------------------------------------------------------------------------
	// Section 2: Display & Behavior
	// -------------------------------------------------------------------------
	$wpc->add_section(
		'fe_sb_behavior_section',
		array(
			'title'    => esc_html__( 'Display & Behavior', 'gradientthemes-frontpage-elements' ),
			'panel'    => 'fe_sales_banner_panel',
			'priority' => 20,
		)
	);

	// Show on.
	$wpc->add_setting(
		'fe_sb_display_on',
		array(
			'default'           => $defaults['display_on'],
			'sanitize_callback' => 'gradientthemes_fpe_sanitize_select',
			'transport'         => 'refresh',
		)
	);
	$wpc->add_control(
		'fe_sb_display_on',
		array(
			'label'   => esc_html__( 'Show Banner On', 'gradientthemes-frontpage-elements' ),
			'section' => 'fe_sb_behavior_section',
			'type'    => 'select',
			'choices' => array(
				'all'  => esc_html__( 'All pages', 'gradientthemes-frontpage-elements' ),
				'home' => esc_html__( 'Homepage only', 'gradientthemes-frontpage-elements' ),
				'shop' => esc_html__( 'Shop & product pages only', 'gradientthemes-frontpage-elements' ),
			),
		)
	);

	// Sticky on scroll.
	$wpc->add_setting(
		'fe_sb_sticky',
		array(
			'default'           => $defaults['sticky'],
			'sanitize_callback' => 'gradientthemes_fpe_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_sticky',
		array(
			'label'   => esc_html__( 'Sticky on Scroll', 'gradientthemes-frontpage-elements' ),
			'section' => 'fe_sb_behavior_section',
			'type'    => 'checkbox',
		)
	);

	// Dismissible toggle.
	$wpc->add_setting(
		'fe_sb_dismissible',
		array(
			'default'           => $defaults['dismissible'],
			'sanitize_callback' => 'gradientthemes_fpe_sanitize_checkbox',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_dismissible',
		array(
			'label'   => esc_html__( 'Allow Visitors to Dismiss Banner', 'gradientthemes-frontpage-elements' ),
			'section' => 'fe_sb_behavior_section',
			'type'    => 'checkbox',
		)
	);

	// Cookie duration (hours).
	$wpc->add_setting(
		'fe_sb_cookie_hours',
		array(
			'default'           => $defaults['cookie_hours'],
			'sanitize_callback' => 'gradientthemes_fpe_sb_sanitize_cookie_hours',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_cookie_hours',
		array(
			'label'           => esc_html__( 'Dismiss Cookie Duration (Hours)', 'gradientthemes-frontpage-elements' ),
			'description'     => esc_html__( 'How long the banner stays hidden after a visitor closes it (1–720 hours).', 'gradientthemes-frontpage-elements' ),
			'section'         => 'fe_sb_behavior_section',
			'type'            => 'number',
			'input_attrs'     => array(
				'min'  => 1,
				'max'  => 720,
				'step' => 1,
			),
			'active_callback' => 'gradientthemes_fpe_sb_is_dismissible_active',
		)
	);

	// -------------------------------------------------------------------------
	// Section 3: Colors & Sizing
	// -------------------------------------------------------------------------
	$wpc->add_section(
		'fe_sb_style_section',
		array(
			'title'    => esc_html__( 'Colors & Sizing', 'gradientthemes-frontpage-elements' ),
			'panel'    => 'fe_sales_banner_panel',
			'priority' => 30,
		)
	);

	$color_controls = array(
		'bg_color'       => esc_html__( 'Background Color', 'gradientthemes-frontpage-elements' ),
		'text_color'     => esc_html__( 'Text Color', 'gradientthemes-frontpage-elements' ),
		'btn_bg_color'   => esc_html__( 'Button Background Color', 'gradientthemes-frontpage-elements' ),
		'btn_text_color' => esc_html__( 'Button Text Color', 'gradientthemes-frontpage-elements' ),
		'timer_bg_color' => esc_html__( 'Countdown Box Background', 'gradientthemes-frontpage-elements' ),
	);

	foreach ( $color_controls as $key => $label ) {
		$setting_id = 'fe_sb_' . $key;
		$wpc->add_setting(
			$setting_id,
			array(
				'default'           => $defaults[ $key ],
				'sanitize_callback' => 'sanitize_hex_color',
				'transport'         => 'postMessage',
			)
		);
		$wpc->add_control(
			new WP_Customize_Color_Control(
				$wpc,
				$setting_id,
				array(
					'label'   => $label,
					'section' => 'fe_sb_style_section',
				)
			)
		);
	}

	// Font size desktop.
	$wpc->add_setting(
		'fe_sb_font_size_desktop',
		array(
			'default'           => $defaults['font_size_desktop'],
			'sanitize_callback' => 'gradientthemes_fpe_sb_sanitize_font_desktop',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_font_size_desktop',
		array(
			'label'       => esc_html__( 'Font Size – Desktop (px)', 'gradientthemes-frontpage-elements' ),
			'section'     => 'fe_sb_style_section',
			'type'        => 'range',
			'input_attrs' => array(
				'min'  => 11,
				'max'  => 22,
				'step' => 1,
			),
		)
	);

	// Font size mobile.
	$wpc->add_setting(
		'fe_sb_font_size_mobile',
		array(
			'default'           => $defaults['font_size_mobile'],
			'sanitize_callback' => 'gradientthemes_fpe_sb_sanitize_font_mobile',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_font_size_mobile',
		array(
			'label'       => esc_html__( 'Font Size – Mobile (px)', 'gradientthemes-frontpage-elements' ),
			'section'     => 'fe_sb_style_section',
			'type'        => 'range',
			'input_attrs' => array(
				'min'  => 10,
				'max'  => 18,
				'step' => 1,
			),
		)
	);

	// Bar height desktop.
	$wpc->add_setting(
		'fe_sb_height_desktop',
		array(
			'default'           => $defaults['height_desktop'],
			'sanitize_callback' => 'gradientthemes_fpe_sb_sanitize_height_desktop',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_height_desktop',
		array(
			'label'       => esc_html__( 'Bar Min Height – Desktop (px)', 'gradientthemes-frontpage-elements' ),
			'section'     => 'fe_sb_style_section',
			'type'        => 'range',
			'input_attrs' => array(
				'min'  => 34,
				'max'  => 96,
				'step' => 2,
			),
		)
	);

	// Bar height mobile.
	$wpc->add_setting(
		'fe_sb_height_mobile',
		array(
			'default'           => $defaults['height_mobile'],
			'sanitize_callback' => 'gradientthemes_fpe_sb_sanitize_height_mobile',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		'fe_sb_height_mobile',
		array(
			'label'       => esc_html__( 'Bar Min Height – Mobile (px)', 'gradientthemes-frontpage-elements' ),
			'section'     => 'fe_sb_style_section',
			'type'        => 'range',
			'input_attrs' => array(
				'min'  => 40,
				'max'  => 120,
				'step' => 2,
			),
		)
	);

	// Selective refresh partial for live Customizer preview.
	if ( isset( $wpc->selective_refresh ) ) {
		$wpc->selective_refresh->add_partial(
			'fe_sales_banner_partial',
			array(
				'selector'            => '#fe-sales-banner-root',
				'container_inclusive' => false,
				'settings'            => array(
					'fe_sb_enable',
					'fe_sb_promo_text',
					'fe_sb_cta_text',
					'fe_sb_cta_url',
					'fe_sb_cta_new_tab',
					'fe_sb_end_datetime',
					'fe_sb_show_labels',
					'fe_sb_expiry_action',
					'fe_sb_expired_message',
					'fe_sb_sticky',
					'fe_sb_dismissible',
					'fe_sb_cookie_hours',
				),
				'render_callback'     => 'gradientthemes_fpe_sb_render_inner',
			)
		);
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_sb_customize_register', 20 );

/**
 * Add body classes when the banner is rendered so sticky header offsets work cleanly.
 *
 * @param array $classes Existing body classes.
 * @return array
 */
function gradientthemes_fpe_sb_body_class( $classes ) {
	if ( gradientthemes_fpe_sb_should_display() ) {
		$classes[] = 'fe-sales-banner-visible';
		if ( gradientthemes_fpe_sb_get( 'sticky' ) ) {
			$classes[] = 'fe-sales-banner-sticky';
		}
	}
	return $classes;
}
add_filter( 'body_class', 'gradientthemes_fpe_sb_body_class' );

/**
 * Build Customizer-generated CSS variables for the Top Sales Banner.
 *
 * @return string
 */
function gradientthemes_fpe_sb_get_css_vars() {
	$defaults = gradientthemes_fpe_sb_defaults();

	$bg       = sanitize_hex_color( gradientthemes_fpe_sb_get( 'bg_color' ) ) ?: $defaults['bg_color'];
	$text     = sanitize_hex_color( gradientthemes_fpe_sb_get( 'text_color' ) ) ?: $defaults['text_color'];
	$btn_bg   = sanitize_hex_color( gradientthemes_fpe_sb_get( 'btn_bg_color' ) ) ?: $defaults['btn_bg_color'];
	$btn_text = sanitize_hex_color( gradientthemes_fpe_sb_get( 'btn_text_color' ) ) ?: $defaults['btn_text_color'];
	$timer_bg = sanitize_hex_color( gradientthemes_fpe_sb_get( 'timer_bg_color' ) ) ?: $defaults['timer_bg_color'];

	// Guard readability across all color palettes (e.g. light banner bg with default white text).
	if ( gradientthemes_fpe_sb_contrast_ratio( $bg, $text ) < 3.0 ) {
		$text = gradientthemes_fpe_sb_contrast_text( $bg );
	}
	if ( gradientthemes_fpe_sb_contrast_ratio( $btn_bg, $btn_text ) < 3.0 ) {
		$btn_text = gradientthemes_fpe_sb_contrast_text( $btn_bg );
	}
	$timer_text = gradientthemes_fpe_sb_contrast_text( $timer_bg );

	$font_desktop   = gradientthemes_fpe_sb_sanitize_font_desktop( gradientthemes_fpe_sb_get( 'font_size_desktop' ) );
	$font_mobile    = gradientthemes_fpe_sb_sanitize_font_mobile( gradientthemes_fpe_sb_get( 'font_size_mobile' ) );
	$height_desktop = gradientthemes_fpe_sb_sanitize_height_desktop( gradientthemes_fpe_sb_get( 'height_desktop' ) );
	$height_mobile  = gradientthemes_fpe_sb_sanitize_height_mobile( gradientthemes_fpe_sb_get( 'height_mobile' ) );

	return sprintf(
		':root{--fe-sb-bg:%1$s;--fe-sb-text:%2$s;--fe-sb-btn-bg:%3$s;--fe-sb-btn-text:%4$s;--fe-sb-timer-bg:%5$s;--fe-sb-timer-text:%6$s;--fe-sb-font-desktop:%7$dpx;--fe-sb-font-mobile:%8$dpx;--fe-sb-height-desktop:%9$dpx;--fe-sb-height-mobile:%10$dpx;}',
		esc_attr( $bg ),
		esc_attr( $text ),
		esc_attr( $btn_bg ),
		esc_attr( $btn_text ),
		esc_attr( $timer_bg ),
		esc_attr( $timer_text ),
		$font_desktop,
		$font_mobile,
		$height_desktop,
		$height_mobile
	);
}

/**
 * Enqueue Top Sales Banner stylesheet, CSS variables, and vanilla JS countdown script.
 * Only enqueued when the banner is enabled & visible on the current page (or in Customizer preview).
 */
function gradientthemes_fpe_sb_enqueue_assets() {
	if ( ! gradientthemes_fpe_sb_is_pro_active() ) {
		return;
	}

	$should_load = gradientthemes_fpe_sb_should_display() || is_customize_preview();
	if ( ! $should_load ) {
		return;
	}

	$css_path = GRADIENTTHEMES_FPE_DIR . 'assets/css/sales-banner.css';
	$js_path  = GRADIENTTHEMES_FPE_DIR . 'assets/js/sales-banner.js';

	if ( file_exists( $css_path ) ) {
		wp_enqueue_style(
			'gradientthemes-frontpage-elements-sales-banner',
			GRADIENTTHEMES_FPE_URI . 'assets/css/sales-banner.css',
			gradientthemes_fpe_style_deps(),
			filemtime( $css_path )
		);
		wp_add_inline_style( 'gradientthemes-frontpage-elements-sales-banner', gradientthemes_fpe_sb_get_css_vars() );
	}

	if ( file_exists( $js_path ) ) {
		wp_enqueue_script(
			'gradientthemes-frontpage-elements-sales-banner',
			GRADIENTTHEMES_FPE_URI . 'assets/js/sales-banner.js',
			array(),
			filemtime( $js_path ),
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'gradientthemes_fpe_sb_enqueue_assets', 25 );

/**
 * Enqueue Customizer live-preview script for postMessage CSS variables & partial re-init.
 */
function gradientthemes_fpe_sb_customize_preview_js() {
	if ( ! gradientthemes_fpe_sb_is_pro_active() ) {
		return;
	}

	$preview_js = GRADIENTTHEMES_FPE_DIR . 'assets/js/customizer-sales-banner-preview.js';
	if ( file_exists( $preview_js ) ) {
		wp_enqueue_script(
			'gradientthemes-frontpage-elements-sales-banner-preview',
			GRADIENTTHEMES_FPE_URI . 'assets/js/customizer-sales-banner-preview.js',
			array( 'customize-preview', 'customize-selective-refresh' ),
			filemtime( $preview_js ),
			true
		);
	}
}
add_action( 'customize_preview_init', 'gradientthemes_fpe_sb_customize_preview_js' );

/**
 * Render the inner banner template (used both on initial page load and selective refresh).
 */
function gradientthemes_fpe_sb_render_inner() {
	if ( ! gradientthemes_fpe_sb_should_display() ) {
		return;
	}

	gradientthemes_fpe_load_template( 'top-sales-banner' );
}

/**
 * Output the Top Sales Banner root container at the very top of <body> via wp_body_open.
 */
function gradientthemes_fpe_sb_render_banner() {
	if ( ! gradientthemes_fpe_sb_is_pro_active() ) {
		return;
	}

	if ( ! gradientthemes_fpe_sb_should_display() && ! is_customize_preview() ) {
		return;
	}

	echo '<div id="fe-sales-banner-root" class="fe-sales-banner-root">';
	gradientthemes_fpe_sb_render_inner();
	echo '</div>';
}
add_action( 'wp_body_open', 'gradientthemes_fpe_sb_render_banner', 5 );
