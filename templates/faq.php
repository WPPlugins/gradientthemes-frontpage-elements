<?php
/**
 * Home Section: Questions & Answers (FAQ accordion)
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'gradientthemes_fpe_faq' ) || ( gradientthemes_fpe_is_home_sections_page() && ! gradientthemes_fpe_is_section_enabled( 'faq' ) ) ) {
	return;
}

$gradientthemes_fpe_items = gradientthemes_fpe_faq_items();
if ( empty( $gradientthemes_fpe_items ) ) {
	return;
}

$gradientthemes_fpe_layout   = gradientthemes_fpe_faq( 'layout' );
$gradientthemes_fpe_layout   = in_array( $gradientthemes_fpe_layout, array( 'single', 'two-col', 'image' ), true ) ? $gradientthemes_fpe_layout : 'two-col';
$gradientthemes_fpe_icon     = gradientthemes_fpe_faq( 'icon' );
$gradientthemes_fpe_icon     = in_array( $gradientthemes_fpe_icon, array( 'plus', 'chevron', 'arrow' ), true ) ? $gradientthemes_fpe_icon : 'plus';
$gradientthemes_fpe_open1    = (bool) gradientthemes_fpe_faq( 'open_first' );
$gradientthemes_fpe_multiple = (bool) gradientthemes_fpe_faq( 'multiple' );
$gradientthemes_fpe_image_id = ( 'image' === $gradientthemes_fpe_layout ) ? absint( gradientthemes_fpe_faq( 'image' ) ) : 0;
$gradientthemes_fpe_title    = gradientthemes_fpe_faq( 'title' );
$gradientthemes_fpe_subtitle = gradientthemes_fpe_faq( 'subtitle' );
$gradientthemes_fpe_btn_text = gradientthemes_fpe_faq( 'btn_text' );
$gradientthemes_fpe_btn_link = gradientthemes_fpe_faq( 'btn_link' );
$gradientthemes_fpe_show_btn = gradientthemes_fpe_faq( 'btn_enable' ) && '' !== $gradientthemes_fpe_btn_text && '' !== $gradientthemes_fpe_btn_link;

if ( 'image' === $gradientthemes_fpe_layout && ! $gradientthemes_fpe_image_id ) {
	$gradientthemes_fpe_layout = 'single';
}

// Inline CSS custom properties (only for values that are set).
$gradientthemes_fpe_vars = array(
	'--tb-faq-pt' => absint( gradientthemes_fpe_faq( 'padding_top' ) ) . 'px',
	'--tb-faq-pb' => absint( gradientthemes_fpe_faq( 'padding_bottom' ) ) . 'px',
);
foreach ( array(
	'bg_color'     => '--tb-faq-bg',
	'q_color'      => '--tb-faq-q',
	'a_color'      => '--tb-faq-a',
	'border_color' => '--tb-faq-border',
	'accent_color' => '--tb-faq-accent',
) as $gradientthemes_fpe_key => $gradientthemes_fpe_var ) {
	$gradientthemes_fpe_hex = sanitize_hex_color( gradientthemes_fpe_faq( $gradientthemes_fpe_key ) );
	if ( $gradientthemes_fpe_hex ) {
		$gradientthemes_fpe_vars[ $gradientthemes_fpe_var ] = $gradientthemes_fpe_hex;
	}
}
$gradientthemes_fpe_style = '';
foreach ( $gradientthemes_fpe_vars as $gradientthemes_fpe_var => $gradientthemes_fpe_val ) {
	$gradientthemes_fpe_style .= $gradientthemes_fpe_var . ':' . $gradientthemes_fpe_val . ';';
}

$gradientthemes_fpe_uid = wp_unique_id( 'tb-faq-' );

// Split items into columns.
$gradientthemes_fpe_columns = array( $gradientthemes_fpe_items );
if ( 'two-col' === $gradientthemes_fpe_layout && count( $gradientthemes_fpe_items ) > 1 ) {
	$gradientthemes_fpe_columns = array_chunk( $gradientthemes_fpe_items, (int) ceil( count( $gradientthemes_fpe_items ) / 2 ), true );
}

$gradientthemes_fpe_classes = array(
	'tb-section',
	'tb-home-faq',
	'tb-home-faq--' . $gradientthemes_fpe_layout,
	'tb-faq--icon-' . $gradientthemes_fpe_icon,
);
if ( '' !== gradientthemes_fpe_faq( 'bg_color' ) ) {
	$gradientthemes_fpe_classes[] = 'tb-home-faq--has-bg';
}
?>
<section class="<?php echo esc_attr( implode( ' ', $gradientthemes_fpe_classes ) ); ?>" id="faq" style="<?php echo esc_attr( $gradientthemes_fpe_style ); ?>">
	<div class="tb-container">
		<?php if ( '' !== $gradientthemes_fpe_title || '' !== $gradientthemes_fpe_subtitle ) : ?>
			<div class="tb-section__head tb-faq__head">
				<div class="tb-section__heading">
					<?php if ( '' !== $gradientthemes_fpe_title ) : ?>
						<h2 class="tb-section__title"><?php echo esc_html( $gradientthemes_fpe_title ); ?></h2>
					<?php endif; ?>
					<?php if ( '' !== $gradientthemes_fpe_subtitle ) : ?>
						<p class="tb-section__subtitle"><?php echo wp_kses( nl2br( esc_html( $gradientthemes_fpe_subtitle ) ), array( 'br' => array() ) ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="tb-faq__layout">
			<?php if ( $gradientthemes_fpe_image_id ) : ?>
				<div class="tb-faq__media">
					<?php
					echo wp_kses_post(
						wp_get_attachment_image(
							$gradientthemes_fpe_image_id,
							'large',
							false,
							array(
								'class'   => 'tb-faq__image',
								'loading' => 'lazy',
							)
						)
					);
					?>
				</div>
			<?php endif; ?>

			<div class="tb-faq__body">
				<div class="tb-faq" data-tb-faq data-multiple="<?php echo $gradientthemes_fpe_multiple ? 'true' : 'false'; ?>">
					<?php foreach ( $gradientthemes_fpe_columns as $gradientthemes_fpe_col ) : ?>
						<div class="tb-faq__col">
							<?php
							foreach ( $gradientthemes_fpe_col as $gradientthemes_fpe_index => $gradientthemes_fpe_item ) :
								$gradientthemes_fpe_is_open = $gradientthemes_fpe_open1 && 0 === $gradientthemes_fpe_index;
								$gradientthemes_fpe_btn_id  = $gradientthemes_fpe_uid . '-q' . ( $gradientthemes_fpe_index + 1 );
								$gradientthemes_fpe_pan_id  = $gradientthemes_fpe_uid . '-a' . ( $gradientthemes_fpe_index + 1 );
								?>
								<div class="tb-faq__item<?php echo $gradientthemes_fpe_is_open ? ' is-open' : ''; ?>">
									<h3 class="tb-faq__question">
										<button type="button" class="tb-faq__trigger" id="<?php echo esc_attr( $gradientthemes_fpe_btn_id ); ?>" aria-expanded="<?php echo $gradientthemes_fpe_is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $gradientthemes_fpe_pan_id ); ?>">
											<span class="tb-faq__q-text"><?php echo esc_html( $gradientthemes_fpe_item['q'] ); ?></span>
											<span class="tb-faq__icon" aria-hidden="true"></span>
										</button>
									</h3>
									<div class="tb-faq__panel" id="<?php echo esc_attr( $gradientthemes_fpe_pan_id ); ?>" role="region" aria-labelledby="<?php echo esc_attr( $gradientthemes_fpe_btn_id ); ?>"<?php echo $gradientthemes_fpe_is_open ? '' : ' hidden'; ?>>
										<div class="tb-faq__answer">
											<?php echo wp_kses_post( wpautop( $gradientthemes_fpe_item['a'] ) ); ?>
										</div>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( $gradientthemes_fpe_show_btn ) : ?>
					<div class="tb-faq__actions">
						<a class="tb-btn tb-btn-primary" href="<?php echo esc_url( $gradientthemes_fpe_btn_link ); ?>"><?php echo esc_html( $gradientthemes_fpe_btn_text ); ?></a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php gradientthemes_fpe_faq_schema( $gradientthemes_fpe_items ); ?>
</section>
