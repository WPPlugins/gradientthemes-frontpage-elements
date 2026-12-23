<?php
/**
 * Promotional Banners (Banner 1 & Banner 2, up to 4 banners with auto layout).
 *
 * @package Gradientthemes_FPE
 *
 * @var array $args { key: 'banner1'|'banner2' }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gradientthemes_fpe_key = ( isset( $args['key'] ) && in_array( $args['key'], array( 'banner1', 'banner2' ), true ) ) ? $args['key'] : 'banner1';

if ( function_exists( 'gradientthemes_fpe_is_section_enabled' ) && ! gradientthemes_fpe_is_section_enabled( 'banner1' === $gradientthemes_fpe_key ? 'banner-1' : 'banner-2' ) ) {
	return;
}

$gradientthemes_fpe_default_url = ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_page_permalink' ) ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$gradientthemes_fpe_banners     = array();
foreach ( gradientthemes_fpe_banner_items( $gradientthemes_fpe_key ) as $gradientthemes_fpe_item ) {
	$gradientthemes_fpe_banners[] = array(
		'image'     => absint( $gradientthemes_fpe_item['image'] ),
		'link_text' => $gradientthemes_fpe_item['link_text'],
		'link_url'  => '' !== $gradientthemes_fpe_item['link_url'] ? $gradientthemes_fpe_item['link_url'] : $gradientthemes_fpe_default_url,
	);
}

if ( empty( $gradientthemes_fpe_banners ) ) {
	return;
}

$gradientthemes_fpe_count  = count( $gradientthemes_fpe_banners );
$gradientthemes_fpe_height = min( 700, max( 200, absint( gradientthemes_fpe_banner_setting( "{$gradientthemes_fpe_key}_height" ) ) ) );
?>
<section class="tb-section tb-banners-section tb-<?php echo esc_attr( $gradientthemes_fpe_key ); ?>">
	<div class="tb-container">
		<div class="tb-banners tb-banners--count-<?php echo esc_attr( $gradientthemes_fpe_count ); ?>" style="--tb-banner-h:<?php echo esc_attr( $gradientthemes_fpe_height ); ?>px">
			<?php foreach ( $gradientthemes_fpe_banners as $gradientthemes_fpe_banner ) : ?>
				<div class="tb-banner">
					<div class="tb-banner__media">
						<?php
						echo wp_get_attachment_image(
							$gradientthemes_fpe_banner['image'],
							1 === $gradientthemes_fpe_count ? 'full' : 'large',
							false,
							array(
								'class'   => 'tb-banner__img',
								'alt'     => '',
								'loading' => 'lazy',
								'sizes'   => '(max-width: 600px) 100vw, (max-width: 1024px) 50vw, ' . absint( 100 / $gradientthemes_fpe_count ) . 'vw',
							)
						);
						?>
					</div>
					<div class="tb-banner__content">
						<a class="tb-banner__link" href="<?php echo esc_url( $gradientthemes_fpe_banner['link_url'] ); ?>">
							<?php echo esc_html( $gradientthemes_fpe_banner['link_text'] ? $gradientthemes_fpe_banner['link_text'] : __( 'Shop Now', 'gradientthemes-frontpage-elements' ) ); ?>
							<?php echo wp_kses( gradientthemes_fpe_icon( 'arrow' ), gradientthemes_fpe_svg_allowed_html() ); ?>
						</a>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
