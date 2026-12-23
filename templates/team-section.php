<?php
/**
 * Home Section: Our Team (section markup).
 *
 * @package Gradientthemes_FPE
 *
 * @var array $args { members: array }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gradientthemes_fpe_members = isset( $args['members'] ) ? $args['members'] : array();
if ( empty( $gradientthemes_fpe_members ) ) {
	return;
}

$gradientthemes_fpe_layout = gradientthemes_fpe_team( 'layout' );
$gradientthemes_fpe_layout = in_array( $gradientthemes_fpe_layout, array( 'grid', 'slider', 'overlay' ), true ) ? $gradientthemes_fpe_layout : 'grid';
$gradientthemes_fpe_cols   = in_array( (string) gradientthemes_fpe_team( 'columns' ), array( '2', '3', '4' ), true ) ? (int) gradientthemes_fpe_team( 'columns' ) : 4;
$gradientthemes_fpe_shape  = in_array( gradientthemes_fpe_team( 'shape' ), array( 'square', 'rounded', 'circle' ), true ) ? gradientthemes_fpe_team( 'shape' ) : 'rounded';
$gradientthemes_fpe_hover  = in_array( gradientthemes_fpe_team( 'hover' ), array( 'none', 'zoom', 'grayscale' ), true ) ? gradientthemes_fpe_team( 'hover' ) : 'zoom';
$gradientthemes_fpe_social = (bool) gradientthemes_fpe_team( 'show_social' );
$gradientthemes_fpe_bio    = (bool) gradientthemes_fpe_team( 'show_bio' );
$gradientthemes_fpe_title  = gradientthemes_fpe_team( 'title' );
$gradientthemes_fpe_sub    = gradientthemes_fpe_team( 'subtitle' );
$gradientthemes_fpe_nets   = gradientthemes_fpe_team_networks();
$gradientthemes_fpe_slider = 'slider' === $gradientthemes_fpe_layout;

// CSS custom properties.
$gradientthemes_fpe_vars = array(
	'--tb-team-cols' => $gradientthemes_fpe_cols,
	'--tb-team-pt'   => absint( gradientthemes_fpe_team( 'padding_top' ) ) . 'px',
	'--tb-team-pb'   => absint( gradientthemes_fpe_team( 'padding_bottom' ) ) . 'px',
);
foreach ( array(
	'bg_color'    => '--tb-team-bg',
	'name_color'  => '--tb-team-name',
	'role_color'  => '--tb-team-role',
	'bio_color'   => '--tb-team-bio',
	'icon_color'  => '--tb-team-icon',
	'icon_hover'  => '--tb-team-icon-hover',
	'card_bg'     => '--tb-team-card-bg',
	'card_border' => '--tb-team-card-border',
) as $gradientthemes_fpe_key => $gradientthemes_fpe_var ) {
	$gradientthemes_fpe_hex = sanitize_hex_color( gradientthemes_fpe_team( $gradientthemes_fpe_key ) );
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
	'tb-home-team',
	'tb-home-team--' . $gradientthemes_fpe_layout,
	'tb-team--shape-' . $gradientthemes_fpe_shape,
	'tb-team--hover-' . $gradientthemes_fpe_hover,
);
if ( '' !== gradientthemes_fpe_team( 'bg_color' ) ) {
	$gradientthemes_fpe_classes[] = 'tb-home-team--has-bg';
}

$gradientthemes_fpe_svg_kses = gradientthemes_fpe_svg_allowed_html();
?>
<section class="<?php echo esc_attr( implode( ' ', $gradientthemes_fpe_classes ) ); ?>" id="team" style="<?php echo esc_attr( $gradientthemes_fpe_style ); ?>">
	<div class="tb-container">
		<?php if ( '' !== $gradientthemes_fpe_title || '' !== $gradientthemes_fpe_sub ) : ?>
			<div class="tb-section__head tb-team__head">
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

		<div class="tb-team"<?php if ( $gradientthemes_fpe_slider ) : ?> data-tb-team-slider data-autoplay="<?php echo gradientthemes_fpe_team( 'autoplay' ) ? 'true' : 'false'; ?>" data-speed="<?php echo esc_attr( absint( gradientthemes_fpe_team( 'speed' ) ) ); ?>"<?php endif; ?>>
			<div class="tb-team__track"<?php if ( $gradientthemes_fpe_slider ) : ?> tabindex="0" aria-roledescription="carousel" aria-label="<?php echo esc_attr( $gradientthemes_fpe_title ? $gradientthemes_fpe_title : __( 'Our Team', 'gradientthemes-frontpage-elements' ) ); ?>"<?php endif; ?>>
				<?php
				foreach ( $gradientthemes_fpe_members as $gradientthemes_fpe_m ) :
					$gradientthemes_fpe_alt   = trim( $gradientthemes_fpe_m['name'] . ( '' !== $gradientthemes_fpe_m['role'] ? ', ' . $gradientthemes_fpe_m['role'] : '' ) );
					$gradientthemes_fpe_links = array();
					if ( $gradientthemes_fpe_social ) {
						foreach ( $gradientthemes_fpe_nets as $gradientthemes_fpe_net => $gradientthemes_fpe_net_label ) {
							if ( '' !== $gradientthemes_fpe_m[ $gradientthemes_fpe_net ] ) {
								$gradientthemes_fpe_links[ $gradientthemes_fpe_net ] = array( $gradientthemes_fpe_m[ $gradientthemes_fpe_net ], $gradientthemes_fpe_net_label );
							}
						}
					}
					$gradientthemes_fpe_has_bio = $gradientthemes_fpe_bio && '' !== trim( wp_strip_all_tags( $gradientthemes_fpe_m['bio'] ) );
					$gradientthemes_fpe_img     = $gradientthemes_fpe_m['photo'] ? wp_get_attachment_image(
						$gradientthemes_fpe_m['photo'],
						'medium_large',
						false,
						array(
							'class'    => 'tb-team__img',
							'alt'      => $gradientthemes_fpe_alt,
							'loading'  => 'lazy',
							'decoding' => 'async',
							'sizes'    => '(max-width: 600px) 100vw, (max-width: 1024px) 50vw, ' . (int) round( 100 / $gradientthemes_fpe_cols ) . 'vw',
						)
					) : '';
					$gradientthemes_fpe_has_img = '' !== $gradientthemes_fpe_img;
					$gradientthemes_fpe_use_ovl = ( 'overlay' === $gradientthemes_fpe_layout ) && $gradientthemes_fpe_has_img;
					?>
					<article class="tb-team__card<?php echo $gradientthemes_fpe_has_img ? '' : ' tb-team__card--no-media'; ?>">
						<?php if ( $gradientthemes_fpe_has_img ) : ?>
							<div class="tb-team__media">
								<?php echo wp_kses_post( $gradientthemes_fpe_img ); ?>

								<?php if ( $gradientthemes_fpe_use_ovl && ( $gradientthemes_fpe_has_bio || $gradientthemes_fpe_links ) ) : ?>
									<div class="tb-team__overlay">
										<?php if ( $gradientthemes_fpe_has_bio ) : ?>
											<div class="tb-team__bio"><?php echo wp_kses_post( $gradientthemes_fpe_m['bio'] ); ?></div>
										<?php endif; ?>
										<?php if ( $gradientthemes_fpe_links ) : ?>
											<?php gradientthemes_fpe_team_social_list( $gradientthemes_fpe_links, $gradientthemes_fpe_m['name'] ); ?>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<div class="tb-team__body">
							<h3 class="tb-team__name">
								<?php if ( '' !== $gradientthemes_fpe_m['profile'] ) : ?>
									<a href="<?php echo esc_url( $gradientthemes_fpe_m['profile'] ); ?>"><?php echo esc_html( $gradientthemes_fpe_m['name'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $gradientthemes_fpe_m['name'] ); ?>
								<?php endif; ?>
							</h3>
							<?php if ( '' !== $gradientthemes_fpe_m['role'] ) : ?>
								<p class="tb-team__role"><?php echo esc_html( $gradientthemes_fpe_m['role'] ); ?></p>
							<?php endif; ?>

							<?php if ( ! $gradientthemes_fpe_use_ovl ) : ?>
								<?php if ( $gradientthemes_fpe_has_bio ) : ?>
									<div class="tb-team__bio"><?php echo wp_kses_post( $gradientthemes_fpe_m['bio'] ); ?></div>
								<?php endif; ?>
								<?php if ( $gradientthemes_fpe_links ) : ?>
									<?php gradientthemes_fpe_team_social_list( $gradientthemes_fpe_links, $gradientthemes_fpe_m['name'] ); ?>
								<?php endif; ?>
							<?php endif; ?>

							<?php if ( '' !== $gradientthemes_fpe_m['email'] ) : ?>
								<a class="tb-team__email" href="mailto:<?php echo esc_attr( antispambot( $gradientthemes_fpe_m['email'] ) ); ?>">
									<?php echo wp_kses( gradientthemes_fpe_team_icon( 'mail' ), $gradientthemes_fpe_svg_kses ); ?>
									<span><?php echo esc_html( antispambot( $gradientthemes_fpe_m['email'] ) ); ?></span>
								</a>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<?php if ( $gradientthemes_fpe_slider && ( gradientthemes_fpe_team( 'arrows' ) || gradientthemes_fpe_team( 'dots' ) ) ) : ?>
				<div class="tb-team__controls">
					<?php if ( gradientthemes_fpe_team( 'arrows' ) ) : ?>
						<button type="button" class="tb-team__arrow tb-team__prev" aria-label="<?php echo esc_attr__( 'Previous team members', 'gradientthemes-frontpage-elements' ); ?>"><?php echo wp_kses( gradientthemes_fpe_team_icon( 'prev' ), $gradientthemes_fpe_svg_kses ); ?></button>
					<?php endif; ?>
					<?php if ( gradientthemes_fpe_team( 'dots' ) ) : ?>
						<div class="tb-team__dots"></div>
					<?php endif; ?>
					<?php if ( gradientthemes_fpe_team( 'arrows' ) ) : ?>
						<button type="button" class="tb-team__arrow tb-team__next" aria-label="<?php echo esc_attr__( 'Next team members', 'gradientthemes-frontpage-elements' ); ?>"><?php echo wp_kses( gradientthemes_fpe_team_icon( 'next' ), $gradientthemes_fpe_svg_kses ); ?></button>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
