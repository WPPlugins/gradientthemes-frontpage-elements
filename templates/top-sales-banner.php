<?php
/**
 * Gradient Front Page Elements - Top Sales Banner template.
 *
 * Can be overridden in a theme at `template-parts/home/top-sales-banner.php`.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$fe_sb_promo_text      = (string) gradientthemes_fpe_sb_get( 'promo_text' );
$fe_sb_cta_text        = trim( (string) gradientthemes_fpe_sb_get( 'cta_text' ) );
$fe_sb_cta_url         = trim( (string) gradientthemes_fpe_sb_get( 'cta_url' ) );
$fe_sb_cta_new_tab     = (bool) gradientthemes_fpe_sb_get( 'cta_new_tab' );
$fe_sb_end_ts          = gradientthemes_fpe_sb_get_end_timestamp();
$fe_sb_expiry_action   = (string) gradientthemes_fpe_sb_get( 'expiry_action' );
$fe_sb_expired_message = (string) gradientthemes_fpe_sb_get( 'expired_message' );
$fe_sb_sticky          = (bool) gradientthemes_fpe_sb_get( 'sticky' );
$fe_sb_dismissible     = (bool) gradientthemes_fpe_sb_get( 'dismissible' );
$fe_sb_cookie_hours    = gradientthemes_fpe_sb_sanitize_cookie_hours( gradientthemes_fpe_sb_get( 'cookie_hours' ) );
$fe_sb_show_labels     = (bool) gradientthemes_fpe_sb_get( 'show_labels' );
$fe_sb_is_preview      = is_customize_preview();

$fe_sb_now        = time();
$fe_sb_remaining  = $fe_sb_end_ts > 0 ? max( 0, $fe_sb_end_ts - $fe_sb_now ) : 0;
$fe_sb_is_expired = ( $fe_sb_end_ts > 0 && $fe_sb_remaining <= 0 );

$fe_sb_days  = (int) floor( $fe_sb_remaining / DAY_IN_SECONDS );
$fe_sb_hours = (int) floor( ( $fe_sb_remaining % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
$fe_sb_mins  = (int) floor( ( $fe_sb_remaining % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
$fe_sb_secs  = (int) ( $fe_sb_remaining % MINUTE_IN_SECONDS );

$fe_sb_end_readable = '';
if ( $fe_sb_end_ts > 0 ) {
	$fe_sb_end_readable = wp_date(
		get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
		$fe_sb_end_ts,
		wp_timezone()
	);
}

$fe_sb_classes = array( 'fe-sales-banner' );
if ( $fe_sb_sticky ) {
	$fe_sb_classes[] = 'fe-sales-banner--sticky';
}
if ( $fe_sb_dismissible ) {
	$fe_sb_classes[] = 'fe-sales-banner--dismissible';
}
if ( ! $fe_sb_show_labels ) {
	$fe_sb_classes[] = 'fe-sales-banner--no-labels';
}
if ( $fe_sb_is_expired && 'message' === $fe_sb_expiry_action ) {
	$fe_sb_classes[] = 'is-expired';
}

$fe_sb_cta_href = '' !== $fe_sb_cta_url ? $fe_sb_cta_url : '#';
?>
<div
	id="fe-sales-banner"
	class="<?php echo esc_attr( implode( ' ', $fe_sb_classes ) ); ?>"
	role="region"
	aria-label="<?php echo esc_attr__( 'Sales promotion announcement', 'gradientthemes-frontpage-elements' ); ?>"
	data-end="<?php echo esc_attr( (string) $fe_sb_end_ts ); ?>"
	data-expiry-action="<?php echo esc_attr( $fe_sb_expiry_action ); ?>"
	data-expired-message="<?php echo esc_attr( $fe_sb_expired_message ); ?>"
	data-dismissible="<?php echo esc_attr( $fe_sb_dismissible ? '1' : '0' ); ?>"
	data-cookie-hours="<?php echo esc_attr( (string) $fe_sb_cookie_hours ); ?>"
	data-sticky="<?php echo esc_attr( $fe_sb_sticky ? '1' : '0' ); ?>"
	data-preview="<?php echo esc_attr( $fe_sb_is_preview ? '1' : '0' ); ?>"
>
	<div class="fe-sales-banner__inner">
		<?php if ( '' !== trim( $fe_sb_promo_text ) || $fe_sb_is_expired ) : ?>
			<span class="fe-sales-banner__text">
				<?php
				if ( $fe_sb_is_expired && 'message' === $fe_sb_expiry_action ) {
					echo esc_html( $fe_sb_expired_message );
				} else {
					echo esc_html( $fe_sb_promo_text );
				}
				?>
			</span>
		<?php endif; ?>

		<?php if ( $fe_sb_end_ts > 0 || '' !== $fe_sb_cta_text ) : ?>
			<div class="fe-sales-banner__actions">
				<?php if ( $fe_sb_end_ts > 0 && ! ( $fe_sb_is_expired && 'message' === $fe_sb_expiry_action ) ) : ?>
					<div class="fe-sales-banner__countdown" aria-live="off" dir="ltr">
						<span class="fe-sb-unit">
							<span class="fe-sb-value" data-unit="days"><?php echo esc_html( str_pad( (string) $fe_sb_days, 2, '0', STR_PAD_LEFT ) ); ?></span>
							<?php if ( $fe_sb_show_labels ) : ?>
								<span class="fe-sb-label"><?php echo esc_html__( 'Days', 'gradientthemes-frontpage-elements' ); ?></span>
							<?php endif; ?>
						</span>
						<span class="fe-sb-sep" aria-hidden="true">:</span>
						<span class="fe-sb-unit">
							<span class="fe-sb-value" data-unit="hours"><?php echo esc_html( str_pad( (string) $fe_sb_hours, 2, '0', STR_PAD_LEFT ) ); ?></span>
							<?php if ( $fe_sb_show_labels ) : ?>
								<span class="fe-sb-label"><?php echo esc_html__( 'Hrs', 'gradientthemes-frontpage-elements' ); ?></span>
							<?php endif; ?>
						</span>
						<span class="fe-sb-sep" aria-hidden="true">:</span>
						<span class="fe-sb-unit">
							<span class="fe-sb-value" data-unit="minutes"><?php echo esc_html( str_pad( (string) $fe_sb_mins, 2, '0', STR_PAD_LEFT ) ); ?></span>
							<?php if ( $fe_sb_show_labels ) : ?>
								<span class="fe-sb-label"><?php echo esc_html__( 'Min', 'gradientthemes-frontpage-elements' ); ?></span>
							<?php endif; ?>
						</span>
						<span class="fe-sb-sep" aria-hidden="true">:</span>
						<span class="fe-sb-unit">
							<span class="fe-sb-value" data-unit="seconds"><?php echo esc_html( str_pad( (string) $fe_sb_secs, 2, '0', STR_PAD_LEFT ) ); ?></span>
							<?php if ( $fe_sb_show_labels ) : ?>
								<span class="fe-sb-label"><?php echo esc_html__( 'Sec', 'gradientthemes-frontpage-elements' ); ?></span>
							<?php endif; ?>
						</span>
					</div>
					<?php if ( '' !== $fe_sb_end_readable ) : ?>
						<span class="screen-reader-text fe-sales-banner__sr-end">
							<?php
							printf(
								/* translators: %s: formatted sale end date and time. */
								esc_html__( 'Offer ends on %s.', 'gradientthemes-frontpage-elements' ),
								esc_html( $fe_sb_end_readable )
							);
							?>
						</span>
					<?php endif; ?>
				<?php endif; ?>

				<?php if ( '' !== $fe_sb_cta_text && ! ( $fe_sb_is_expired && 'message' === $fe_sb_expiry_action ) ) : ?>
					<a
						class="fe-sales-banner__cta"
						href="<?php echo esc_url( $fe_sb_cta_href ); ?>"
						<?php if ( $fe_sb_cta_new_tab ) : ?>
							target="_blank" rel="noopener noreferrer"
						<?php endif; ?>
					>
						<?php echo esc_html( $fe_sb_cta_text ); ?>
					</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $fe_sb_dismissible ) : ?>
		<button
			type="button"
			class="fe-sales-banner__dismiss"
			aria-label="<?php echo esc_attr__( 'Dismiss announcement banner', 'gradientthemes-frontpage-elements' ); ?>"
		>
			<span aria-hidden="true">&times;</span>
		</button>
	<?php endif; ?>
</div>
