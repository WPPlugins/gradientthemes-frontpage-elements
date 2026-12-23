<?php
/**
 * Home Section: Testimonials (section markup).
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

$gradientthemes_fpe_layout   = in_array( gradientthemes_fpe_testi( 'layout' ), array( 'slider-1', 'slider-3', 'grid', 'featured' ), true ) ? gradientthemes_fpe_testi( 'layout' ) : 'slider-3';
$gradientthemes_fpe_cols     = in_array( (string) gradientthemes_fpe_testi( 'per_view' ), array( '1', '2', '3', '4' ), true ) ? (int) gradientthemes_fpe_testi( 'per_view' ) : 3;
if ( 'slider-1' === $gradientthemes_fpe_layout ) {
	$gradientthemes_fpe_cols = 1;
}
$gradientthemes_fpe_stars    = (bool) gradientthemes_fpe_testi( 'show_stars' );
$gradientthemes_fpe_photo    = (bool) gradientthemes_fpe_testi( 'show_photo' );
$gradientthemes_fpe_quote    = (bool) gradientthemes_fpe_testi( 'show_quote' );
$gradientthemes_fpe_verified = (bool) gradientthemes_fpe_testi( 'show_verified' );
$gradientthemes_fpe_title    = gradientthemes_fpe_testi( 'title' );
$gradientthemes_fpe_sub      = gradientthemes_fpe_testi( 'subtitle' );
$gradientthemes_fpe_slider   = in_array( $gradientthemes_fpe_layout, array( 'slider-1', 'slider-3' ), true );
$gradientthemes_fpe_bg_id    = absint( gradientthemes_fpe_testi( 'bg_image' ) );
$gradientthemes_fpe_bg_url   = $gradientthemes_fpe_bg_id ? wp_get_attachment_image_url( $gradientthemes_fpe_bg_id, 'full' ) : '';

$gradientthemes_fpe_vars = array(
	'--tb-testi-cols' => $gradientthemes_fpe_cols,
	'--tb-testi-pt'   => absint( gradientthemes_fpe_testi( 'padding_top' ) ) . 'px',
	'--tb-testi-pb'   => absint( gradientthemes_fpe_testi( 'padding_bottom' ) ) . 'px',
);
if ( $gradientthemes_fpe_bg_url ) {
	$gradientthemes_fpe_ov_color = sanitize_hex_color( gradientthemes_fpe_testi( 'overlay_color' ) ) ?: '#243026';
	$gradientthemes_fpe_ov_alpha = round( gradientthemes_fpe_testi_sanitize_opacity( gradientthemes_fpe_testi( 'overlay_opacity' ) ) / 100, 2 );
	$gradientthemes_fpe_vars['--tb-testi-ov-color'] = $gradientthemes_fpe_ov_color;
	$gradientthemes_fpe_vars['--tb-testi-ov-alpha'] = (string) $gradientthemes_fpe_ov_alpha;
}
foreach ( array(
	'bg_color'    => '--tb-testi-bg',
	'card_bg'     => '--tb-testi-card-bg',
	'card_border' => '--tb-testi-card-border',
	'quote_color' => '--tb-testi-quote',
	'name_color'  => '--tb-testi-name',
	'role_color'  => '--tb-testi-role',
	'star_color'  => '--tb-testi-star',
	'icon_color'  => '--tb-testi-icon',
	'nav_color'   => '--tb-testi-nav',
) as $gradientthemes_fpe_key => $gradientthemes_fpe_var ) {
	$gradientthemes_fpe_hex = sanitize_hex_color( gradientthemes_fpe_testi( $gradientthemes_fpe_key ) );
	if ( $gradientthemes_fpe_hex ) {
		$gradientthemes_fpe_vars[ $gradientthemes_fpe_var ] = $gradientthemes_fpe_hex;
	}
}
$gradientthemes_fpe_style = '';
foreach ( $gradientthemes_fpe_vars as $gradientthemes_fpe_var => $gradientthemes_fpe_val ) {
	$gradientthemes_fpe_style .= $gradientthemes_fpe_var . ':' . $gradientthemes_fpe_val . ';';
}
if ( $gradientthemes_fpe_bg_url ) {
	$gradientthemes_fpe_style .= 'background-image:url(' . esc_url( $gradientthemes_fpe_bg_url ) . ');';
}

$gradientthemes_fpe_classes = array(
	'tb-section',
	'tb-home-testimonials',
	'tb-testi--' . $gradientthemes_fpe_layout,
);
if ( '' !== gradientthemes_fpe_testi( 'bg_color' ) || $gradientthemes_fpe_bg_url ) {
	$gradientthemes_fpe_classes[] = 'tb-home-testimonials--has-bg';
}
if ( $gradientthemes_fpe_bg_url ) {
	$gradientthemes_fpe_classes[] = 'tb-home-testimonials--has-img';
}

$gradientthemes_fpe_svg_kses = gradientthemes_fpe_svg_allowed_html();
$gradientthemes_fpe_uid      = wp_unique_id( 'tb-testi-' );
?>
<section class="<?php echo esc_attr( implode( ' ', $gradientthemes_fpe_classes ) ); ?>" id="testimonials" style="<?php echo esc_attr( $gradientthemes_fpe_style ); ?>">
	<?php if ( $gradientthemes_fpe_bg_url ) : ?>
		<span class="tb-testi__backdrop" aria-hidden="true"></span>
	<?php endif; ?>
	<div class="tb-container">
		<?php if ( '' !== $gradientthemes_fpe_title || '' !== $gradientthemes_fpe_sub ) : ?>
			<div class="tb-section__head tb-testi__head">
				<div class="tb-section__heading">
					<?php if ( '' !== $gradientthemes_fpe_title ) : ?>
						<h2 class="tb-section__title"><?php echo esc_html( $gradientthemes_fpe_title ); ?></h2>
					<?php endif; ?>
					<?php if ( '' !== $gradientthemes_fpe_sub ) : ?>
						<p class="tb-section__subtitle"><?php echo wp_kses( nl2br( esc_html( $gradientthemes_fpe_sub ) ), array( 'br' => array() ) ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( 'featured' === $gradientthemes_fpe_layout ) : ?>
			<div class="tb-testi-featured" data-tb-testi-featured>
				<div class="tb-testi-featured__avatars" role="tablist" aria-label="<?php echo esc_attr__( 'Customer reviews', 'gradientthemes-frontpage-elements' ); ?>">
					<?php foreach ( $gradientthemes_fpe_items as $gradientthemes_fpe_i => $gradientthemes_fpe_it ) : ?>
						<button type="button" role="tab" class="tb-testi-featured__tab<?php echo 0 === $gradientthemes_fpe_i ? ' is-active' : ''; ?>" id="<?php echo esc_attr( $gradientthemes_fpe_uid . '-tab-' . $gradientthemes_fpe_i ); ?>" aria-selected="<?php echo 0 === $gradientthemes_fpe_i ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $gradientthemes_fpe_uid . '-panel-' . $gradientthemes_fpe_i ); ?>" tabindex="<?php echo 0 === $gradientthemes_fpe_i ? '0' : '-1'; ?>">
							<?php
							if ( $gradientthemes_fpe_photo ) {
								echo wp_kses( gradientthemes_fpe_testi_avatar( $gradientthemes_fpe_it ), $gradientthemes_fpe_svg_kses );
							}
							?>
							<span class="tb-testi-featured__who">
								<strong class="tb-testi__name"><?php echo esc_html( $gradientthemes_fpe_it['name'] ); ?></strong>
								<?php if ( '' !== $gradientthemes_fpe_it['role'] ) : ?>
									<span class="tb-testi__role"><?php echo esc_html( $gradientthemes_fpe_it['role'] ); ?></span>
								<?php endif; ?>
							</span>
						</button>
					<?php endforeach; ?>
				</div>

				<div class="tb-testi-featured__stage">
					<?php foreach ( $gradientthemes_fpe_items as $gradientthemes_fpe_i => $gradientthemes_fpe_it ) : ?>
						<article class="tb-testi__card tb-testi-featured__panel" id="<?php echo esc_attr( $gradientthemes_fpe_uid . '-panel-' . $gradientthemes_fpe_i ); ?>" role="tabpanel" aria-labelledby="<?php echo esc_attr( $gradientthemes_fpe_uid . '-tab-' . $gradientthemes_fpe_i ); ?>"<?php echo 0 === $gradientthemes_fpe_i ? '' : ' hidden'; ?>>
							<div class="tb-testi__top">
								<?php
								if ( $gradientthemes_fpe_stars ) {
									echo wp_kses( gradientthemes_fpe_testi_stars( $gradientthemes_fpe_it['rating'] ), $gradientthemes_fpe_svg_kses );
								}
								if ( $gradientthemes_fpe_quote ) {
									echo wp_kses( gradientthemes_fpe_testi_quote_icon(), $gradientthemes_fpe_svg_kses );
								}
								?>
							</div>
							<blockquote class="tb-testi__quote"><?php echo wp_kses_post( wpautop( $gradientthemes_fpe_it['text'] ) ); ?></blockquote>
							<footer class="tb-testi__footer">
								<div class="tb-testi__meta">
									<strong class="tb-testi__name"><?php echo esc_html( $gradientthemes_fpe_it['name'] ); ?></strong>
									<?php if ( $gradientthemes_fpe_verified && $gradientthemes_fpe_it['verified'] ) : ?>
										<span class="tb-testi__verified"><?php echo wp_kses( gradientthemes_fpe_icon( 'check' ), $gradientthemes_fpe_svg_kses ); ?><span><?php echo esc_html__( 'Verified Buyer', 'gradientthemes-frontpage-elements' ); ?></span></span>
									<?php endif; ?>
									<?php if ( '' !== $gradientthemes_fpe_it['product'] || '' !== $gradientthemes_fpe_it['date'] ) : ?>
										<span class="tb-testi__submeta">
											<?php
											echo esc_html(
												implode(
													' · ',
													array_filter( array( $gradientthemes_fpe_it['product'], $gradientthemes_fpe_it['date'] ) )
												)
											);
											?>
										</span>
									<?php endif; ?>
								</div>
							</footer>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		<?php else : ?>
			<div class="tb-testi"<?php if ( $gradientthemes_fpe_slider ) : ?> data-tb-testi-slider data-autoplay="<?php echo gradientthemes_fpe_testi( 'autoplay' ) ? 'true' : 'false'; ?>" data-speed="<?php echo esc_attr( absint( gradientthemes_fpe_testi( 'speed' ) ) ); ?>" data-pause-hover="<?php echo gradientthemes_fpe_testi( 'pause_hover' ) ? 'true' : 'false'; ?>" data-loop="<?php echo gradientthemes_fpe_testi( 'loop' ) ? 'true' : 'false'; ?>"<?php endif; ?>>
				<div class="tb-testi__stage">
					<?php if ( $gradientthemes_fpe_slider && gradientthemes_fpe_testi( 'arrows' ) ) : ?>
						<button type="button" class="tb-testi__arrow tb-testi__prev" aria-label="<?php echo esc_attr__( 'Previous testimonials', 'gradientthemes-frontpage-elements' ); ?>"><?php echo wp_kses( gradientthemes_fpe_icon( 'prev' ), $gradientthemes_fpe_svg_kses ); ?></button>
					<?php endif; ?>

					<div class="tb-testi__track"<?php if ( $gradientthemes_fpe_slider ) : ?> tabindex="0" aria-roledescription="carousel" aria-label="<?php echo esc_attr( $gradientthemes_fpe_title ? $gradientthemes_fpe_title : __( 'Customer testimonials', 'gradientthemes-frontpage-elements' ) ); ?>"<?php endif; ?>>
						<?php foreach ( $gradientthemes_fpe_items as $gradientthemes_fpe_it ) : ?>
							<article class="tb-testi__card">
								<?php if ( $gradientthemes_fpe_stars || $gradientthemes_fpe_quote ) : ?>
									<div class="tb-testi__top">
										<?php
										if ( $gradientthemes_fpe_stars ) {
											echo wp_kses( gradientthemes_fpe_testi_stars( $gradientthemes_fpe_it['rating'] ), $gradientthemes_fpe_svg_kses );
										}
										if ( $gradientthemes_fpe_quote ) {
											echo wp_kses( gradientthemes_fpe_testi_quote_icon(), $gradientthemes_fpe_svg_kses );
										}
										?>
									</div>
								<?php endif; ?>

								<blockquote class="tb-testi__quote"><?php echo wp_kses_post( wpautop( $gradientthemes_fpe_it['text'] ) ); ?></blockquote>

								<?php if ( '' !== $gradientthemes_fpe_it['product'] || '' !== $gradientthemes_fpe_it['date'] ) : ?>
									<p class="tb-testi__submeta">
										<?php
										echo esc_html(
											implode(
												' · ',
												array_filter( array( $gradientthemes_fpe_it['product'], $gradientthemes_fpe_it['date'] ) )
											)
										);
										?>
									</p>
								<?php endif; ?>

								<footer class="tb-testi__footer">
									<?php
									if ( $gradientthemes_fpe_photo ) {
										echo wp_kses( gradientthemes_fpe_testi_avatar( $gradientthemes_fpe_it ), $gradientthemes_fpe_svg_kses );
									}
									?>
									<div class="tb-testi__meta">
										<div class="tb-testi__author-row">
											<strong class="tb-testi__name"><?php echo esc_html( $gradientthemes_fpe_it['name'] ); ?></strong>
											<?php if ( $gradientthemes_fpe_verified && $gradientthemes_fpe_it['verified'] ) : ?>
												<span class="tb-testi__verified"><?php echo wp_kses( gradientthemes_fpe_icon( 'check' ), $gradientthemes_fpe_svg_kses ); ?><span><?php echo esc_html__( 'Verified Buyer', 'gradientthemes-frontpage-elements' ); ?></span></span>
											<?php endif; ?>
										</div>
										<?php if ( '' !== $gradientthemes_fpe_it['role'] ) : ?>
											<span class="tb-testi__role"><?php echo esc_html( $gradientthemes_fpe_it['role'] ); ?></span>
										<?php endif; ?>
									</div>
								</footer>
							</article>
						<?php endforeach; ?>
					</div>

					<?php if ( $gradientthemes_fpe_slider && gradientthemes_fpe_testi( 'arrows' ) ) : ?>
						<button type="button" class="tb-testi__arrow tb-testi__next" aria-label="<?php echo esc_attr__( 'Next testimonials', 'gradientthemes-frontpage-elements' ); ?>"><?php echo wp_kses( gradientthemes_fpe_icon( 'next' ), $gradientthemes_fpe_svg_kses ); ?></button>
					<?php endif; ?>
				</div>

				<?php if ( $gradientthemes_fpe_slider && gradientthemes_fpe_testi( 'dots' ) ) : ?>
					<div class="tb-testi__controls">
						<div class="tb-testi__dots"></div>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php gradientthemes_fpe_testi_schema( $gradientthemes_fpe_items ); ?>
</section>
