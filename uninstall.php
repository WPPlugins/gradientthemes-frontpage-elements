<?php
/**
 * Uninstall handler for FrontPage Elements.
 *
 * Runs when the user deletes the plugin from WordPress Admin.
 * Preserves user-created posts by default unless GRADIENTTHEMES_FRONTPAGE_ELEMENTS_REMOVE_ALL_DATA
 * is defined as true, and cleans up any plugin options.
 *
 * @package Gradientthemes_Frontpage_Elements
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'gradientthemes_frontpage_elements_version' );

if ( defined( 'GRADIENTTHEMES_FRONTPAGE_ELEMENTS_REMOVE_ALL_DATA' ) && true === GRADIENTTHEMES_FRONTPAGE_ELEMENTS_REMOVE_ALL_DATA ) {
	$gradientthemes_frontpage_elements_post_types = array(
		'gtfe_service',
		'gtfe_team',
		'gtfe_testimonial',
		'gtfe_faq',
	);

	foreach ( $gradientthemes_frontpage_elements_post_types as $gradientthemes_frontpage_elements_post_type ) {
		$gradientthemes_frontpage_elements_posts = get_posts(
			array(
				'post_type'     => $gradientthemes_frontpage_elements_post_type,
				'post_status'   => 'any',
				'numberposts'   => -1,
				'fields'        => 'ids',
				'no_found_rows' => true,
			)
		);

		if ( ! empty( $gradientthemes_frontpage_elements_posts ) ) {
			foreach ( $gradientthemes_frontpage_elements_posts as $gradientthemes_frontpage_elements_post_id ) {
				wp_delete_post( (int) $gradientthemes_frontpage_elements_post_id, true );
			}
		}
	}
}
