<?php
/**
 * Home Section: Services (section markup).
 *
 * @package Gradientthemes_FPE
 *
 * @var array $args { items: array }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gradientthemes_fpe_items = isset( $args['items'] ) ? $args['items'] : array();
if ( empty( $gradientthemes_fpe_items ) ) {
	return;
}

$gradientthemes_fpe_layout   = in_array( gradientthemes_fpe_svc( 'layout' ), array( 'top', 'left', 'boxed', 'strip' ), true ) ? gradientthemes_fpe_svc( 'layout' ) : 'top';
$gradientthemes_fpe_cols     = in_array( (string) gradientthemes_fpe_svc( 'columns' ), array( '3', '4', '5', '6' ), true ) ? (int) gradientthemes_fpe_svc( 'columns' ) : 4;
$gradientthemes_fpe_istyle   = in_array( gradientthemes_fpe_svc( 'icon_style' ), array( 'plain', 'circle', 'square' ), true ) ? gradientthemes_fpe_svc( 'icon_style' ) : 'circle';
$gradientthemes_fpe_hover    = in_array( gradientthemes_fpe_svc( 'hover' ), array( 'none', 'lift', 'fill' ), true ) ? gradientthemes_fpe_svc( 'hover' ) : 'lift';
$gradientthemes_fpe_isize    = gradientthemes_fpe_svc_sanitize_icon_size( gradientthemes_fpe_svc( 'icon_size' ) );
$gradientthemes_fpe_heading  = (bool) gradientthemes_fpe_svc( 'show_heading' );
$gradientthemes_fpe_title    = gradientthemes_fpe_svc( 'title' );
$gradientthemes_fpe_sub      = gradientthemes_fpe_svc( 'subtitle' );
$gradientthemes_fpe_has_h    = $gradientthemes_fpe_heading && ( '' !== $gradientthemes_fpe_title || '' !== $gradientthemes_fpe_sub );
$gradientthemes_fpe_title_id = wp_unique_id( 'tb-services-title-' );

$gradientthemes_fpe_vars = array(
	'--tb-svc-cols'             => $gradientthemes_fpe_cols,
	'--tb-svc-icon-size'        => $gradientthemes_fpe_isize . 'px',
	'--tb-svc-container-radius' => gradientthemes_fpe_svc_sanitize_padding( gradientthemes_fpe_svc( 'container_radius' ) ) . 'px',
	'--tb-svc-pt'               => absint( gradientthemes_fpe_svc( 'padding_top' ) ) . 'px',
	'--tb-svc-pb'               => absint( gradientthemes_fpe_svc( 'padding_bottom' ) ) . 'px',
);
foreach ( array(
	'bg_color'      => '--tb-svc-bg',
	'container_bg'  => '--tb-svc-container-bg',
	'icon_color'    => '--tb-svc-icon',
	'icon_bg'       => '--tb-svc-icon-bg',
	'title_color'   => '--tb-svc-title',
	'text_color'    => '--tb-svc-text',
	'card_bg'       => '--tb-svc-card-bg',
	'card_border'   => '--tb-svc-card-border',
	'divider_color' => '--tb-svc-divider',
) as $gradientthemes_fpe_key => $gradientthemes_fpe_var ) {
	$gradientthemes_fpe_hex = sanitize_hex_color( gradientthemes_fpe_svc( $gradientthemes_fpe_key ) );
	if ( $gradientthemes_fpe_hex ) {
		$gradientthemes_fpe_vars[ $gradientthemes_fpe_var ] = $gradientthemes_fpe_hex;
	}
}
$gradientthemes_fpe_style = '';
foreach ( $gradientthemes_fpe_vars as $gradientthemes_fpe_var => $gradientthemes_fpe_val ) {
	$gradientthemes_fpe_style .= $gradientthemes_fpe_var . ':' . $gradientthemes_fpe_val . ';';
}

$gradientthemes_fpe_classes = array(
	'tb-section',
	'tb-home-services',
	'tb-svc--' . $gradientthemes_fpe_layout,
	'tb-svc--icon-' . $gradientthemes_fpe_istyle,
	'tb-svc--hover-' . $gradientthemes_fpe_hover,
);
if ( '' !== gradientthemes_fpe_svc( 'bg_color' ) ) {
	$gradientthemes_fpe_classes[] = 'tb-home-services--has-bg';
}
if ( ! $gradientthemes_fpe_has_h ) {
	$gradientthemes_fpe_classes[] = 'tb-svc--no-heading';
}
?>
<section class="<?php echo esc_attr( implode( ' ', $gradientthemes_fpe_classes ) ); ?>" id="services"<?php echo $gradientthemes_fpe_has_h && '' !== $gradientthemes_fpe_title ? ' aria-labelledby="' . esc_attr( $gradientthemes_fpe_title_id ) . '"' : ' aria-label="' . esc_attr( '' !== $gradientthemes_fpe_title ? $gradientthemes_fpe_title : __( 'Store benefits', 'gradientthemes-frontpage-elements' ) ) . '"'; ?> style="<?php echo esc_attr( $gradientthemes_fpe_style ); ?>">
	<div class="tb-container">
		<?php if ( $gradientthemes_fpe_has_h ) : ?>
			<div class="tb-section__head tb-svc__head">
				<div class="tb-section__heading">
					<?php if ( '' !== $gradientthemes_fpe_title ) : ?>
						<h2 class="tb-section__title" id="<?php echo esc_attr( $gradientthemes_fpe_title_id ); ?>"><?php echo esc_html( $gradientthemes_fpe_title ); ?></h2>
					<?php endif; ?>
					<?php if ( '' !== $gradientthemes_fpe_sub ) : ?>
						<p class="tb-section__subtitle"><?php echo nl2br( esc_html( $gradientthemes_fpe_sub ) ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<ul class="tb-svc" role="list">
			<?php foreach ( $gradientthemes_fpe_items as $gradientthemes_fpe_item ) : ?>
				<?php
				$gradientthemes_fpe_icon = '';
				if ( 'font' === $gradientthemes_fpe_item['icon_type'] && '' !== $gradientthemes_fpe_item['icon'] ) {
					$gradientthemes_fpe_icon = '<span class="dashicons ' . esc_attr( $gradientthemes_fpe_item['icon'] ) . '"></span>';
				} elseif ( 'svg' === $gradientthemes_fpe_item['icon_type'] && '' !== $gradientthemes_fpe_item['svg'] ) {
					$gradientthemes_fpe_icon = wp_kses( $gradientthemes_fpe_item['svg'], gradientthemes_fpe_svc_svg_kses() );
				} elseif ( 'image' === $gradientthemes_fpe_item['icon_type'] && $gradientthemes_fpe_item['image'] ) {
					$gradientthemes_fpe_icon = wp_get_attachment_image(
						$gradientthemes_fpe_item['image'],
						'thumbnail',
						false,
						array(
							'class'   => 'tb-svc__img',
							'alt'     => '',
							'loading' => 'lazy',
						)
					);
				}
				$gradientthemes_fpe_tag      = '' !== $gradientthemes_fpe_item['link'] ? 'a' : 'div';
				$gradientthemes_fpe_icon_ksa = array_merge(
					gradientthemes_fpe_svg_allowed_html(),
					function_exists( 'gradientthemes_fpe_svc_svg_kses' ) ? gradientthemes_fpe_svc_svg_kses() : array()
				);
				?>
				<li class="tb-svc__item">
					<<?php echo esc_attr( $gradientthemes_fpe_tag ); ?> class="tb-svc__inner"<?php if ( 'a' === $gradientthemes_fpe_tag ) : ?> href="<?php echo esc_url( $gradientthemes_fpe_item['link'] ); ?>"<?php if ( $gradientthemes_fpe_item['new_tab'] ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?><?php endif; ?>>
						<?php if ( $gradientthemes_fpe_icon ) : ?>
							<span class="tb-svc__icon" aria-hidden="true"><?php echo wp_kses( $gradientthemes_fpe_icon, $gradientthemes_fpe_icon_ksa ); ?></span>
						<?php endif; ?>
						<span class="tb-svc__content">
							<span class="tb-svc__title"><?php echo esc_html( $gradientthemes_fpe_item['title'] ); ?></span>
							<?php if ( '' !== trim( wp_strip_all_tags( $gradientthemes_fpe_item['text'] ) ) ) : ?>
								<span class="tb-svc__text"><?php echo wp_kses_post( $gradientthemes_fpe_item['text'] ); ?></span>
							<?php endif; ?>
							<?php if ( 'a' === $gradientthemes_fpe_tag && $gradientthemes_fpe_item['new_tab'] ) : ?>
								<span class="screen-reader-text"><?php echo esc_html__( '(opens in a new tab)', 'gradientthemes-frontpage-elements' ); ?></span>
							<?php endif; ?>
						</span>
					</<?php echo esc_attr( $gradientthemes_fpe_tag ); ?>>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
