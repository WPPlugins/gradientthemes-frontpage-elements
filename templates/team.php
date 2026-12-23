<?php
/**
 * Home Section: Our Team (wrapper used as the selective refresh container).
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'gradientthemes_fpe_team_render' ) ) {
	return;
}

// Outside the Customizer, skip the wrapper entirely when disabled.
if ( gradientthemes_fpe_is_home_sections_page() && ! gradientthemes_fpe_is_section_enabled( 'team' ) && ! is_customize_preview() ) {
	return;
}
?>
<div id="tb-team-partial" class="tb-team-partial">
	<?php gradientthemes_fpe_team_render(); ?>
</div>
