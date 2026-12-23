<?php
/**
 * Custom Post Types registration for FrontPage Elements.
 *
 * Registers lightweight CPTs using native WordPress core UI:
 * - gtfe_service     (Title, Editor, Thumbnail, Page Attributes)
 * - gtfe_team        (Title, Editor, Thumbnail, Excerpt, Page Attributes)
 * - gtfe_testimonial (Title, Editor, Thumbnail, Excerpt, Page Attributes)
 * - gtfe_faq         (Title, Editor, Page Attributes)
 *
 * @package Gradientthemes_Frontpage_Elements
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gradientthemes_Frontpage_Elements_Post_Types
 */
class Gradientthemes_Frontpage_Elements_Post_Types {

	/**
	 * Hook post type registration into WordPress.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'filter_title_placeholder' ), 10, 2 );
	}

	/**
	 * Register all FrontPage Elements custom post types.
	 *
	 * @return void
	 */
	public static function register_post_types() {
		// 1. Services CPT (gtfe_service).
		$service_labels = array(
			'name'                  => _x( 'Services', 'Post type general name', 'gradientthemes-frontpage-elements' ),
			'singular_name'         => _x( 'Service', 'Post type singular name', 'gradientthemes-frontpage-elements' ),
			'menu_name'             => _x( 'Services', 'Admin Menu text', 'gradientthemes-frontpage-elements' ),
			'name_admin_bar'        => _x( 'Service', 'Add New on Toolbar', 'gradientthemes-frontpage-elements' ),
			'add_new'               => __( 'Add New', 'gradientthemes-frontpage-elements' ),
			'add_new_item'          => __( 'Add New Service', 'gradientthemes-frontpage-elements' ),
			'new_item'              => __( 'New Service', 'gradientthemes-frontpage-elements' ),
			'edit_item'             => __( 'Edit Service', 'gradientthemes-frontpage-elements' ),
			'view_item'             => __( 'View Service', 'gradientthemes-frontpage-elements' ),
			'all_items'             => __( 'All Services', 'gradientthemes-frontpage-elements' ),
			'search_items'          => __( 'Search Services', 'gradientthemes-frontpage-elements' ),
			'not_found'             => __( 'No services found.', 'gradientthemes-frontpage-elements' ),
			'not_found_in_trash'    => __( 'No services found in Trash.', 'gradientthemes-frontpage-elements' ),
			'featured_image'        => _x( 'Service Icon / Image', 'Overrides the "Featured Image" phrase', 'gradientthemes-frontpage-elements' ),
			'set_featured_image'    => _x( 'Set service icon / image', 'Overrides the "Set featured image" phrase', 'gradientthemes-frontpage-elements' ),
			'remove_featured_image' => _x( 'Remove service icon / image', 'Overrides the "Remove featured image" phrase', 'gradientthemes-frontpage-elements' ),
			'use_featured_image'    => _x( 'Use as service icon / image', 'Overrides the "Use as featured image" phrase', 'gradientthemes-frontpage-elements' ),
		);

		register_post_type(
			'gtfe_service',
			array(
				'labels'              => $service_labels,
				'description'         => __( 'Service items displayed via the [gradientthemes_frontpage_elements_services] shortcode.', 'gradientthemes-frontpage-elements' ),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'tools.php',
				'show_in_rest'        => true,
				'capability_type'     => 'post',
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'exclude_from_search' => true,
			)
		);

		// 2. Team CPT (gtfe_team).
		$team_labels = array(
			'name'                  => _x( 'Team', 'Post type general name', 'gradientthemes-frontpage-elements' ),
			'singular_name'         => _x( 'Team Member', 'Post type singular name', 'gradientthemes-frontpage-elements' ),
			'menu_name'             => _x( 'Team', 'Admin Menu text', 'gradientthemes-frontpage-elements' ),
			'name_admin_bar'        => _x( 'Team Member', 'Add New on Toolbar', 'gradientthemes-frontpage-elements' ),
			'add_new'               => __( 'Add New', 'gradientthemes-frontpage-elements' ),
			'add_new_item'          => __( 'Add New Team Member', 'gradientthemes-frontpage-elements' ),
			'new_item'              => __( 'New Team Member', 'gradientthemes-frontpage-elements' ),
			'edit_item'             => __( 'Edit Team Member', 'gradientthemes-frontpage-elements' ),
			'view_item'             => __( 'View Team Member', 'gradientthemes-frontpage-elements' ),
			'all_items'             => __( 'All Team Members', 'gradientthemes-frontpage-elements' ),
			'search_items'          => __( 'Search Team Members', 'gradientthemes-frontpage-elements' ),
			'not_found'             => __( 'No team members found.', 'gradientthemes-frontpage-elements' ),
			'not_found_in_trash'    => __( 'No team members found in Trash.', 'gradientthemes-frontpage-elements' ),
			'featured_image'        => _x( 'Member Photo', 'Overrides the "Featured Image" phrase', 'gradientthemes-frontpage-elements' ),
			'set_featured_image'    => _x( 'Set member photo', 'Overrides the "Set featured image" phrase', 'gradientthemes-frontpage-elements' ),
			'remove_featured_image' => _x( 'Remove member photo', 'Overrides the "Remove featured image" phrase', 'gradientthemes-frontpage-elements' ),
			'use_featured_image'    => _x( 'Use as member photo', 'Overrides the "Use as member photo" phrase', 'gradientthemes-frontpage-elements' ),
		);

		register_post_type(
			'gtfe_team',
			array(
				'labels'              => $team_labels,
				'description'         => __( 'Team members displayed via the [gradientthemes_frontpage_elements_team] shortcode. Use Excerpt for Role/Position.', 'gradientthemes-frontpage-elements' ),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'tools.php',
				'show_in_rest'        => true,
				'capability_type'     => 'post',
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'exclude_from_search' => true,
			)
		);

		// 3. Testimonials CPT (gtfe_testimonial).
		$testimonial_labels = array(
			'name'                  => _x( 'Testimonials', 'Post type general name', 'gradientthemes-frontpage-elements' ),
			'singular_name'         => _x( 'Testimonial', 'Post type singular name', 'gradientthemes-frontpage-elements' ),
			'menu_name'             => _x( 'Testimonials', 'Admin Menu text', 'gradientthemes-frontpage-elements' ),
			'name_admin_bar'        => _x( 'Testimonial', 'Add New on Toolbar', 'gradientthemes-frontpage-elements' ),
			'add_new'               => __( 'Add New', 'gradientthemes-frontpage-elements' ),
			'add_new_item'          => __( 'Add New Testimonial', 'gradientthemes-frontpage-elements' ),
			'new_item'              => __( 'New Testimonial', 'gradientthemes-frontpage-elements' ),
			'edit_item'             => __( 'Edit Testimonial', 'gradientthemes-frontpage-elements' ),
			'view_item'             => __( 'View Testimonial', 'gradientthemes-frontpage-elements' ),
			'all_items'             => __( 'All Testimonials', 'gradientthemes-frontpage-elements' ),
			'search_items'          => __( 'Search Testimonials', 'gradientthemes-frontpage-elements' ),
			'not_found'             => __( 'No testimonials found.', 'gradientthemes-frontpage-elements' ),
			'not_found_in_trash'    => __( 'No testimonials found in Trash.', 'gradientthemes-frontpage-elements' ),
			'featured_image'        => _x( 'Client Avatar', 'Overrides the "Featured Image" phrase', 'gradientthemes-frontpage-elements' ),
			'set_featured_image'    => _x( 'Set client avatar', 'Overrides the "Set featured image" phrase', 'gradientthemes-frontpage-elements' ),
			'remove_featured_image' => _x( 'Remove client avatar', 'Overrides the "Remove featured image" phrase', 'gradientthemes-frontpage-elements' ),
			'use_featured_image'    => _x( 'Use as client avatar', 'Overrides the "Use as client avatar" phrase', 'gradientthemes-frontpage-elements' ),
		);

		register_post_type(
			'gtfe_testimonial',
			array(
				'labels'              => $testimonial_labels,
				'description'         => __( 'Client testimonials displayed via the [gradientthemes_frontpage_elements_testimonials] shortcode. Use Excerpt for Company/Role.', 'gradientthemes-frontpage-elements' ),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'tools.php',
				'show_in_rest'        => true,
				'capability_type'     => 'post',
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'exclude_from_search' => true,
			)
		);

		// 4. FAQs CPT (gtfe_faq).
		$faq_labels = array(
			'name'               => _x( 'FAQs', 'Post type general name', 'gradientthemes-frontpage-elements' ),
			'singular_name'      => _x( 'FAQ', 'Post type singular name', 'gradientthemes-frontpage-elements' ),
			'menu_name'          => _x( 'FAQs', 'Admin Menu text', 'gradientthemes-frontpage-elements' ),
			'name_admin_bar'     => _x( 'FAQ', 'Add New on Toolbar', 'gradientthemes-frontpage-elements' ),
			'add_new'            => __( 'Add New', 'gradientthemes-frontpage-elements' ),
			'add_new_item'       => __( 'Add New FAQ', 'gradientthemes-frontpage-elements' ),
			'new_item'           => __( 'New FAQ', 'gradientthemes-frontpage-elements' ),
			'edit_item'          => __( 'Edit FAQ', 'gradientthemes-frontpage-elements' ),
			'view_item'          => __( 'View FAQ', 'gradientthemes-frontpage-elements' ),
			'all_items'          => __( 'All FAQs', 'gradientthemes-frontpage-elements' ),
			'search_items'       => __( 'Search FAQs', 'gradientthemes-frontpage-elements' ),
			'not_found'          => __( 'No FAQs found.', 'gradientthemes-frontpage-elements' ),
			'not_found_in_trash' => __( 'No FAQs found in Trash.', 'gradientthemes-frontpage-elements' ),
		);

		register_post_type(
			'gtfe_faq',
			array(
				'labels'              => $faq_labels,
				'description'         => __( 'Frequently asked questions displayed via the [gradientthemes_frontpage_elements_faq] shortcode.', 'gradientthemes-frontpage-elements' ),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'tools.php',
				'show_in_rest'        => true,
				'capability_type'     => 'post',
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor', 'page-attributes' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'exclude_from_search' => true,
			)
		);
	}

	/**
	 * Customize the title placeholder text for FrontPage Elements CPTs to guide users naturally.
	 *
	 * @param string  $title Placeholder text.
	 * @param WP_Post $post  Current post object.
	 * @return string
	 */
	public static function filter_title_placeholder( $title, $post ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return $title;
		}

		switch ( $post->post_type ) {
			case 'gtfe_service':
				return __( 'Enter service title', 'gradientthemes-frontpage-elements' );
			case 'gtfe_team':
				return __( 'Enter team member name (use Excerpt for role/title)', 'gradientthemes-frontpage-elements' );
			case 'gtfe_testimonial':
				return __( 'Enter client name (use Excerpt for company/role)', 'gradientthemes-frontpage-elements' );
			case 'gtfe_faq':
				return __( 'Enter question (use content editor for answer)', 'gradientthemes-frontpage-elements' );
			default:
				return $title;
		}
	}
}
