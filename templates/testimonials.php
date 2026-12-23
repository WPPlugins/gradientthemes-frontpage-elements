<?php
/**
 * Home Section: Testimonials (selective refresh wrapper).
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'gradientthemes_fpe_testi_render' ) ) {
	return;
}

if ( gradientthemes_fpe_is_home_sections_page() && ! gradientthemes_fpe_is_section_enabled( 'testimonials' ) && ! is_customize_preview() ) {
	return;
}
?>
<div id="tb-testimonials-partial" class="tb-testimonials-partial">
	<?php gradientthemes_fpe_testi_render(); ?>
</div>
