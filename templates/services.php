<?php
/**
 * Home Section 2: Services / store benefits (selective refresh wrapper).
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'gradientthemes_fpe_svc_render' ) ) {
	return;
}

if ( gradientthemes_fpe_is_home_sections_page() && ! gradientthemes_fpe_is_section_enabled( 'services' ) && ! is_customize_preview() ) {
	return;
}
?>
<div id="tb-services-partial" class="tb-services-partial">
	<?php gradientthemes_fpe_svc_render(); ?>
</div>
