<?php
/**
 * Gradient Front Page Elements - Hero Slide Fields meta box on posts.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Hero Slide Fields" meta box on posts.
 */
function gradientthemes_fpe_slide_meta_box() {
	add_meta_box(
		'gradientthemes_fpe_slide_fields',
		esc_html__( 'Hero Slide Fields', 'gradientthemes-frontpage-elements' ),
		'gradientthemes_fpe_slide_meta_box_html',
		'post',
		'side'
	);
}
add_action( 'add_meta_boxes', 'gradientthemes_fpe_slide_meta_box' );

/**
 * Meta box markup.
 *
 * @param WP_Post $post Post.
 */
function gradientthemes_fpe_slide_meta_box_html( $post ) {
	wp_nonce_field( 'gradientthemes_fpe_slide_meta', 'gradientthemes_fpe_slide_meta_nonce' );
	$fields = array(
		'_gradientthemes_fpe_slide_subtitle' => array( __( 'Small Label', 'gradientthemes-frontpage-elements' ), 'text' ),
		'_gradientthemes_fpe_slide_text'     => array( __( 'Text (blank = excerpt)', 'gradientthemes-frontpage-elements' ), 'textarea' ),
		'_gradientthemes_fpe_slide_btn_text' => array( __( 'Button Text', 'gradientthemes-frontpage-elements' ), 'text' ),
		'_gradientthemes_fpe_slide_btn_url'  => array( __( 'Button Link (blank = Shop)', 'gradientthemes-frontpage-elements' ), 'url' ),
	);
	foreach ( $fields as $key => $field ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<p><label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $field[0] ) . '</strong></label><br />';
		if ( 'textarea' === $field[1] ) {
			echo '<textarea class="widefat" rows="3" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input class="widefat" type="' . esc_attr( $field[1] ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" />';
		}
		echo '</p>';
	}
}

/**
 * Save slide meta.
 *
 * @param int $post_id Post ID.
 */
function gradientthemes_fpe_save_slide_meta( $post_id ) {
	if ( ! isset( $_POST['gradientthemes_fpe_slide_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gradientthemes_fpe_slide_meta_nonce'] ) ), 'gradientthemes_fpe_slide_meta' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$fields = array(
		'_gradientthemes_fpe_slide_subtitle' => 'sanitize_text_field',
		'_gradientthemes_fpe_slide_text'     => 'sanitize_textarea_field',
		'_gradientthemes_fpe_slide_btn_text' => 'sanitize_text_field',
		'_gradientthemes_fpe_slide_btn_url'  => 'esc_url_raw',
	);
	foreach ( $fields as $key => $cb ) {
		$value = isset( $_POST[ $key ] ) ? call_user_func( $cb, wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}
add_action( 'save_post_post', 'gradientthemes_fpe_save_slide_meta' );

/**
 * Apply custom Hero Slide Fields post meta to post-based slides via the theme's filter.
 *
 * @param array $slides Hero slides array.
 * @return array
 */
function gradientthemes_fpe_apply_post_slide_meta( $slides ) {
	if ( ! is_array( $slides ) ) {
		return $slides;
	}
	foreach ( $slides as &$slide ) {
		if ( empty( $slide['post_id'] ) ) {
			continue;
		}
		$pid      = absint( $slide['post_id'] );
		$subtitle = get_post_meta( $pid, '_gradientthemes_fpe_slide_subtitle', true );
		$text     = get_post_meta( $pid, '_gradientthemes_fpe_slide_text', true );
		$btn_text = get_post_meta( $pid, '_gradientthemes_fpe_slide_btn_text', true );
		$btn_url  = get_post_meta( $pid, '_gradientthemes_fpe_slide_btn_url', true );

		if ( '' !== (string) $subtitle ) {
			$slide['subtitle'] = $subtitle;
		}
		if ( '' !== (string) $text ) {
			$slide['text'] = $text;
		}
		if ( '' !== (string) $btn_text ) {
			$slide['btn_text'] = $btn_text;
		}
		if ( '' !== (string) $btn_url ) {
			$slide['btn_url'] = $btn_url;
		}
	}
	unset( $slide );
	return $slides;
}
add_filter( 'horizon_store_hero_slides', 'gradientthemes_fpe_apply_post_slide_meta', 5 );
