<?php
/**
 * Gradient Front Page Elements - Simple Social Share Buttons for WooCommerce Single Product.
 *
 * Renders lightweight, zero-external-script social share links (Facebook, X,
 * Pinterest, WhatsApp, Copy Link) on single product pages using the active
 * theme's styling and copy-link JS.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determine whether Social Share Buttons should be displayed on single product pages.
 *
 * @return bool
 */
function gradientthemes_fpe_sp_show_share() {
	return (bool) get_theme_mod( 'tb_sp_show_share', true );
}

/**
 * Register the "Show Social Share Buttons" Customizer toggle inside the theme's Product Page section.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function gradientthemes_fpe_social_share_customize_register( $wp_customize ) {
	if ( ! class_exists( 'WooCommerce' ) || ! $wp_customize->get_section( 'tb_product_page_section' ) ) {
		return;
	}

	$wp_customize->add_setting(
		'tb_sp_show_share',
		array(
			'default'           => true,
			'sanitize_callback' => 'gradientthemes_fpe_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'tb_sp_show_share',
		array(
			'label'   => esc_html__( 'Show Social Share Buttons', 'gradientthemes-frontpage-elements' ),
			'section' => 'tb_product_page_section',
			'type'    => 'checkbox',
		)
	);

	if ( isset( $wp_customize->selective_refresh ) ) {
		$wp_customize->selective_refresh->add_partial(
			'tb_sp_show_share',
			array(
				'selector'            => '.tb-sp-share',
				'settings'            => array( 'tb_sp_show_share' ),
				'container_inclusive' => true,
				'render_callback'     => 'gradientthemes_fpe_sp_social_share',
				'fallback_refresh'    => true,
			)
		);
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_social_share_customize_register', 30 );

/**
 * Render Lightweight Social Share Buttons on WooCommerce single product pages.
 */
function gradientthemes_fpe_sp_social_share() {
	if ( ! class_exists( 'WooCommerce' ) || ! is_product() || ! gradientthemes_fpe_sp_show_share() ) {
		return;
	}

	global $product;
	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product( get_the_ID() );
	}
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$url   = get_permalink( $product->get_id() );
	$title = $product->get_name();
	$img   = wp_get_attachment_image_url( $product->get_image_id(), 'large' );

	$links = array(
		'facebook'  => array(
			'label' => __( 'Share on Facebook', 'gradientthemes-frontpage-elements' ),
			'url'   => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ),
			'svg'   => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8.5a.5.5 0 0 1 .5-.5z"/>',
		),
		'twitter'   => array(
			'label' => __( 'Share on X', 'gradientthemes-frontpage-elements' ),
			'url'   => 'https://twitter.com/intent/tweet?url=' . rawurlencode( $url ) . '&text=' . rawurlencode( $title ),
			'svg'   => '<path d="M5 4l14 16M19 4L5 20"/>',
		),
		'pinterest' => array(
			'label' => __( 'Pin on Pinterest', 'gradientthemes-frontpage-elements' ),
			'url'   => 'https://pinterest.com/pin/create/button/?url=' . rawurlencode( $url ) . '&description=' . rawurlencode( $title ) . ( $img ? '&media=' . rawurlencode( $img ) : '' ),
			'svg'   => '<circle cx="12" cy="12" r="9"/><path d="M10.5 16.5l1.5-6M9.5 11.5c0-2 1.4-3.5 3.3-3.5 1.8 0 3 1.2 3 2.9 0 1.9-1.1 3.3-2.6 3.3-.8 0-1.4-.4-1.6-1"/>',
		),
		'whatsapp'  => array(
			'label' => __( 'Share on WhatsApp', 'gradientthemes-frontpage-elements' ),
			'url'   => 'https://api.whatsapp.com/send?text=' . rawurlencode( $title . ' ' . $url ),
			'svg'   => '<path d="M4 20l1.3-3.8A8.5 8.5 0 1 1 8 19z"/><path d="M9.2 8.6c0 3 2.6 5.9 5.8 6.2l1-1.4-1.9-1-0.8.8c-1-.4-2.2-1.6-2.6-2.6l.8-.8-1-1.9z"/>',
		),
	);
	?>
	<div class="tb-sp-share" aria-label="<?php echo esc_attr__( 'Share this product', 'gradientthemes-frontpage-elements' ); ?>">
		<span class="tb-sp-share__label"><?php echo esc_html__( 'Share:', 'gradientthemes-frontpage-elements' ); ?></span>
		<div class="tb-sp-share__list">
			<?php foreach ( $links as $key => $item ) : ?>
				<a
					class="tb-sp-share__btn tb-sp-share__btn--<?php echo esc_attr( $key ); ?>"
					href="<?php echo esc_url( $item['url'] ); ?>"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="<?php echo esc_attr( $item['label'] ); ?>"
					title="<?php echo esc_attr( $item['label'] ); ?>"
				>
					<svg class="tb-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?php echo wp_kses( $item['svg'], gradientthemes_fpe_svg_allowed_html() ); ?></svg>
				</a>
			<?php endforeach; ?>
			<button
				type="button"
				class="tb-reset-btn tb-sp-share__btn tb-sp-share__btn--copy"
				data-tb-copy-url="<?php echo esc_url( $url ); ?>"
				data-copied-label="<?php echo esc_attr__( 'Copied!', 'gradientthemes-frontpage-elements' ); ?>"
				aria-label="<?php echo esc_attr__( 'Copy product link', 'gradientthemes-frontpage-elements' ); ?>"
				title="<?php echo esc_attr__( 'Copy link', 'gradientthemes-frontpage-elements' ); ?>"
			>
				<svg class="tb-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
			</button>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'gradientthemes_fpe_sp_social_share', 50 );

/* ==========================================================================
   Contact Section Social Media Buttons (Customizer + Renderer)
   ========================================================================== */

/**
 * Supported social media networks for the Contact section.
 *
 * @return array<string, array{label:string, svg:string}>
 */
function gradientthemes_fpe_contact_social_networks() {
	return array(
		'facebook'  => array(
			'label' => __( 'Facebook URL', 'gradientthemes-frontpage-elements' ),
			'name'  => __( 'Facebook', 'gradientthemes-frontpage-elements' ),
			'svg'   => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8.5a.5.5 0 0 1 .5-.5z"/>',
		),
		'instagram' => array(
			'label' => __( 'Instagram URL', 'gradientthemes-frontpage-elements' ),
			'name'  => __( 'Instagram', 'gradientthemes-frontpage-elements' ),
			'svg'   => '<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.5"/><circle cx="17" cy="7" r="0.8" fill="currentColor" stroke="none"/>',
		),
		'twitter'   => array(
			'label' => __( 'X / Twitter URL', 'gradientthemes-frontpage-elements' ),
			'name'  => __( 'X / Twitter', 'gradientthemes-frontpage-elements' ),
			'svg'   => '<path d="M5 4l14 16M19 4L5 20"/>',
		),
		'youtube'   => array(
			'label' => __( 'YouTube URL', 'gradientthemes-frontpage-elements' ),
			'name'  => __( 'YouTube', 'gradientthemes-frontpage-elements' ),
			'svg'   => '<rect x="3" y="6" width="18" height="12" rx="3.5"/><path d="M10.5 9.5l4.5 2.5-4.5 2.5z" fill="currentColor" stroke="none"/>',
		),
		'pinterest' => array(
			'label' => __( 'Pinterest URL', 'gradientthemes-frontpage-elements' ),
			'name'  => __( 'Pinterest', 'gradientthemes-frontpage-elements' ),
			'svg'   => '<circle cx="12" cy="12" r="9"/><path d="M11 8.5c2.6-1 4.5.8 4 3s-2.4 3.2-4 2.2l-1 4"/>',
		),
		'linkedin'  => array(
			'label' => __( 'LinkedIn URL', 'gradientthemes-frontpage-elements' ),
			'name'  => __( 'LinkedIn', 'gradientthemes-frontpage-elements' ),
			'svg'   => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 11v5M8 8v.01M12 16v-3.5a2 2 0 0 1 4 0V16M12 11v5"/>',
		),
	);
}

/**
 * Register Contact Section social media URL controls inside the theme's Contact Section.
 *
 * @param WP_Customize_Manager $wpc Customizer manager.
 */
function gradientthemes_fpe_contact_socials_customize_register( $wpc ) {
	if ( ! $wpc->get_section( 'tb_hs_contact' ) ) {
		return;
	}

	foreach ( gradientthemes_fpe_contact_social_networks() as $key => $net ) {
		$setting_id = 'tb_hs_contact_' . $key;
		$wpc->add_setting(
			$setting_id,
			array(
				'default'           => '#',
				'sanitize_callback' => 'esc_url_raw',
				'transport'         => 'refresh',
			)
		);
		$wpc->add_control(
			$setting_id,
			array(
				'type'    => 'url',
				'section' => 'tb_hs_contact',
				'label'   => $net['label'],
			)
		);
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_contact_socials_customize_register', 30 );

/**
 * Return configured Contact Section social media URLs.
 *
 * @return array<string, string>
 */
function gradientthemes_fpe_get_contact_socials() {
	$socials = array();
	foreach ( array_keys( gradientthemes_fpe_contact_social_networks() ) as $net ) {
		$url = trim( (string) get_theme_mod( 'tb_hs_contact_' . $net, '#' ) );
		if ( '' !== $url ) {
			$socials[ $net ] = $url;
		}
	}
	return $socials;
}

/**
 * Ensure the Contact info card renders when social links are configured.
 *
 * @param bool $has_details Whether other contact details exist.
 * @return bool
 */
function gradientthemes_fpe_contact_has_social_links( $has_details ) {
	if ( $has_details ) {
		return true;
	}
	return ! empty( gradientthemes_fpe_get_contact_socials() );
}
add_filter( 'horizon_store_contact_has_details', 'gradientthemes_fpe_contact_has_social_links' );

/**
 * Render social media buttons inside the Contact Home Section.
 */
function gradientthemes_fpe_render_contact_social_links() {
	$socials = gradientthemes_fpe_get_contact_socials();
	if ( empty( $socials ) ) {
		return;
	}
	$networks = gradientthemes_fpe_contact_social_networks();
	?>
	<ul class="tb-contact__social" aria-label="<?php echo esc_attr__( 'Social media', 'gradientthemes-frontpage-elements' ); ?>">
		<?php foreach ( $socials as $net => $url ) : ?>
			<?php
			$label = isset( $networks[ $net ]['name'] ) ? $networks[ $net ]['name'] : ucfirst( $net );
			$svg   = isset( $networks[ $net ]['svg'] ) ? $networks[ $net ]['svg'] : '';
			?>
			<li>
				<a href="<?php echo esc_url( $url ); ?>"<?php echo '#' !== $url ? ' target="_blank" rel="noopener noreferrer"' : ''; ?> aria-label="<?php echo esc_attr( $label ); ?>">
					<svg class="tb-icon tb-icon--<?php echo esc_attr( $net ); ?>" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?php echo wp_kses( $svg, gradientthemes_fpe_svg_allowed_html() ); ?></svg>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
}
add_action( 'horizon_store_contact_social_links', 'gradientthemes_fpe_render_contact_social_links' );
