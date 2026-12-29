<?php
/**
 * Gradient Front Page Elements - Lightweight WooCommerce Wishlist (No jQuery)
 *
 * Styles (`assets/css/wishlist-compare.css`) and JS (`assets/js/wishlist-compare.js`)
 * remain in the active theme and are enqueued from the theme directory.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GRADIENTTHEMES_FPE_WISHLIST_META' ) ) {
	define( 'GRADIENTTHEMES_FPE_WISHLIST_META', '_gradientthemes_fpe_wishlist' );
}

if ( ! defined( 'GRADIENTTHEMES_FPE_WISHLIST_MAX' ) ) {
	define( 'GRADIENTTHEMES_FPE_WISHLIST_MAX', 100 );
}

/**
 * Helper: render an inline SVG icon via the theme's horizon_store_icon() if available.
 *
 * @param string $name Icon name.
 * @return string
 */
function gradientthemes_fpe_wc_icon( $name ) {
	if ( function_exists( 'horizon_store_icon' ) ) {
		return horizon_store_icon( $name );
	}
	$fallbacks = array(
		'heart'   => '<svg class="tb-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
		'compare' => '<svg class="tb-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/></svg>',
		'cart'    => '<svg class="tb-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>',
		'close'   => '<svg class="tb-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
	);
	return isset( $fallbacks[ $name ] ) ? $fallbacks[ $name ] : '';
}

/**
 * Helper: render an Add to Cart button using the theme helper if available.
 *
 * @param WC_Product $product Product object.
 * @param string     $extra   Extra CSS class.
 * @return string
 */
function gradientthemes_fpe_wc_atc_button( $product, $extra = '' ) {
	if ( function_exists( 'horizon_store_add_to_cart_button' ) ) {
		return horizon_store_add_to_cart_button( $product, $extra );
	}
	$classes = trim( 'button ' . $extra );
	return sprintf(
		'<a href="%1$s" class="%2$s">%3$s</a>',
		esc_url( $product->add_to_cart_url() ),
		esc_attr( $classes ),
		esc_html( $product->add_to_cart_text() )
	);
}

/**
 * Normalize and validate an array of product IDs.
 *
 * @param mixed $raw_ids Array or comma/hyphen separated string of IDs.
 * @param int   $max     Maximum items allowed.
 * @return int[] Sanitized array of valid parent product IDs.
 */
function gradientthemes_fpe_sanitize_product_ids( $raw_ids, $max = GRADIENTTHEMES_FPE_WISHLIST_MAX ) {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return array();
	}

	if ( is_string( $raw_ids ) ) {
		$decoded = json_decode( $raw_ids, true );
		if ( is_array( $decoded ) ) {
			$raw_ids = $decoded;
		} else {
			$raw_ids = preg_split( '/[\s,\-]+/', trim( $raw_ids ) );
		}
	}

	if ( ! is_array( $raw_ids ) ) {
		return array();
	}

	$valid = array();
	foreach ( $raw_ids as $raw_id ) {
		$id = absint( $raw_id );
		if ( ! $id ) {
			continue;
		}
		$product = wc_get_product( $id );
		if ( ! $product ) {
			continue;
		}
		if ( $product->is_type( 'variation' ) ) {
			$parent_id = absint( $product->get_parent_id() );
			$product   = $parent_id ? wc_get_product( $parent_id ) : null;
			if ( ! $product ) {
				continue;
			}
		}
		$pid = absint( $product->get_id() );
		if ( 'publish' !== get_post_status( $pid ) || ! $product->is_visible() ) {
			continue;
		}
		if ( ! in_array( $pid, $valid, true ) ) {
			$valid[] = $pid;
		}
		if ( count( $valid ) >= $max ) {
			break;
		}
	}

	return $valid;
}

/**
 * Get the logged-in user's saved wishlist IDs from user meta.
 *
 * @param int $user_id Optional user ID. Defaults to current user.
 * @return int[]
 */
function gradientthemes_fpe_get_user_wishlist( $user_id = 0 ) {
	if ( ! $user_id ) {
		$user_id = get_current_user_id();
	}
	if ( ! $user_id ) {
		return array();
	}
	$saved = get_user_meta( $user_id, GRADIENTTHEMES_FPE_WISHLIST_META, true );
	return gradientthemes_fpe_sanitize_product_ids( is_array( $saved ) ? $saved : array() );
}

/**
 * Save wishlist product IDs to user meta.
 *
 * @param int   $user_id User ID.
 * @param array $ids     Product IDs.
 * @return int[] Sanitized saved list.
 */
function gradientthemes_fpe_save_user_wishlist( $user_id, $ids ) {
	$clean = gradientthemes_fpe_sanitize_product_ids( $ids );
	update_user_meta( $user_id, GRADIENTTHEMES_FPE_WISHLIST_META, $clean );
	return $clean;
}

/**
 * Read guest wishlist cookie fallback ("gradientthemes_fpe_wishlist").
 *
 * @return int[]
 */
function gradientthemes_fpe_get_cookie_wishlist() {
	$raw = '';
	if ( ! empty( $_COOKIE['gradientthemes_fpe_wishlist'] ) ) {
		$raw = sanitize_text_field( wp_unslash( $_COOKIE['gradientthemes_fpe_wishlist'] ) );
	}
	return gradientthemes_fpe_sanitize_product_ids( $raw );
}

/**
 * On user login, merge any cookie-fallback wishlist items into user meta.
 *
 * @param string  $user_login Username.
 * @param WP_User $user       WP_User object.
 */
function gradientthemes_fpe_merge_wishlist_on_login( $user_login, $user ) {
	if ( ! class_exists( 'WooCommerce' ) || ! ( $user instanceof WP_User ) ) {
		return;
	}
	$cookie_ids = gradientthemes_fpe_get_cookie_wishlist();
	if ( empty( $cookie_ids ) ) {
		return;
	}
	$user_ids = gradientthemes_fpe_get_user_wishlist( $user->ID );
	$merged   = array_values( array_unique( array_merge( $user_ids, $cookie_ids ) ) );
	gradientthemes_fpe_save_user_wishlist( $user->ID, $merged );
}
add_action( 'wp_login', 'gradientthemes_fpe_merge_wishlist_on_login', 10, 2 );

/**
 * Get the Wishlist page URL (looks up a page using the Wishlist template or "wishlist" slug).
 *
 * @return string
 */
function gradientthemes_fpe_get_wishlist_page_url() {
	static $cached_url = null;
	if ( null !== $cached_url ) {
		return $cached_url;
	}

	$pages = get_pages(
		array(
			'meta_key'   => '_wp_page_template',
			'meta_value' => 'page-wishlist.php',
			'number'     => 1,
		)
	);
	if ( ! empty( $pages ) && 'publish' === $pages[0]->post_status ) {
		$cached_url = get_permalink( $pages[0]->ID );
		return $cached_url;
	}
	$page = get_page_by_path( 'wishlist' );
	if ( $page && 'publish' === $page->post_status ) {
		$cached_url = get_permalink( $page );
		return $cached_url;
	}
	$cached_url = home_url( '/wishlist/' );
	return $cached_url;
}

/**
 * Render the Wishlist page container (populated via AJAX from localStorage / user meta).
 *
 * @return string HTML markup.
 */
function gradientthemes_fpe_wishlist_container_markup() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return '';
	}
	$shop_url = wc_get_page_permalink( 'shop' );
	if ( ! $shop_url ) {
		$shop_url = home_url( '/' );
	}
	ob_start();
	?>
	<div class="tb-wishlist-page tb-wc-list-view" data-tb-wishlist-page data-shop-url="<?php echo esc_url( $shop_url ); ?>">
		<div class="tb-wc-loading" aria-live="polite">
			<span class="tb-spinner" aria-hidden="true"></span>
			<span class="screen-reader-text"><?php echo esc_html__( 'Loading your wishlist…', 'gradientthemes-frontpage-elements' ); ?></span>
		</div>
		<noscript>
			<div class="tb-wc-empty tb-organic-card">
				<p><?php echo esc_html__( 'Please enable JavaScript to view and manage your wishlist.', 'gradientthemes-frontpage-elements' ); ?></p>
				<a class="button tb-btn tb-btn-primary" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Continue Shopping', 'gradientthemes-frontpage-elements' ); ?></a>
			</div>
		</noscript>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'gradientthemes_fpe_wishlist', 'gradientthemes_fpe_wishlist_container_markup' );

/**
 * Automatically inject the Wishlist container on the "wishlist" page if the shortcode is not present.
 *
 * @param string $content Page content.
 * @return string
 */
function gradientthemes_fpe_wishlist_page_content( $content ) {
	if ( ! is_page( 'wishlist' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( false !== strpos( $content, 'data-tb-wishlist-page' ) || has_shortcode( $content, 'gradientthemes_fpe_wishlist' ) ) {
		return $content;
	}
	return $content . gradientthemes_fpe_wishlist_container_markup();
}
add_filter( 'the_content', 'gradientthemes_fpe_wishlist_page_content' );

/**
 * Register the "Show Wishlist & Compare Buttons" Customizer toggle inside the theme's Product Page section.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function gradientthemes_fpe_wishlist_compare_customize_register( $wp_customize ) {
	if ( ! class_exists( 'WooCommerce' ) || ! $wp_customize->get_section( 'tb_product_page_section' ) ) {
		return;
	}

	$wp_customize->add_setting(
		'tb_sp_show_wishlist_compare',
		array(
			'default'           => true,
			'sanitize_callback' => 'gradientthemes_fpe_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'tb_sp_show_wishlist_compare',
		array(
			'label'   => esc_html__( 'Show Wishlist & Compare Buttons', 'gradientthemes-frontpage-elements' ),
			'section' => 'tb_product_page_section',
			'type'    => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'gradientthemes_fpe_wishlist_compare_customize_register', 30 );

/**
 * Render Wishlist and Compare buttons on the Single Product page (after Add to Cart form).
 */
function gradientthemes_fpe_single_product_wishlist_compare_buttons() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	$show = (bool) get_theme_mod( 'tb_sp_show_wishlist_compare', true );
	if ( ! $show ) {
		return;
	}
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$product_id = $product->is_type( 'variation' ) ? absint( $product->get_parent_id() ) : absint( $product->get_id() );
	if ( ! $product_id ) {
		return;
	}
	?>
	<div class="tb-single-product-actions">
		<button type="button" class="tb-reset-btn tb-single-action-btn tb-wishlist-toggle" data-product-id="<?php echo esc_attr( $product_id ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr__( 'Add to wishlist', 'gradientthemes-frontpage-elements' ); ?>">
			<?php echo wp_kses( gradientthemes_fpe_wc_icon( 'heart' ), gradientthemes_fpe_svg_allowed_html() ); ?>
			<span class="tb-single-action-btn__text" data-label-add="<?php echo esc_attr__( 'Add to Wishlist', 'gradientthemes-frontpage-elements' ); ?>" data-label-remove="<?php echo esc_attr__( 'In Wishlist', 'gradientthemes-frontpage-elements' ); ?>"><?php echo esc_html__( 'Add to Wishlist', 'gradientthemes-frontpage-elements' ); ?></span>
		</button>
		<button type="button" class="tb-reset-btn tb-single-action-btn tb-compare-toggle" data-product-id="<?php echo esc_attr( $product_id ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr__( 'Add to compare', 'gradientthemes-frontpage-elements' ); ?>">
			<?php echo wp_kses( gradientthemes_fpe_wc_icon( 'compare' ), gradientthemes_fpe_svg_allowed_html() ); ?>
			<span class="tb-single-action-btn__text" data-label-add="<?php echo esc_attr__( 'Compare', 'gradientthemes-frontpage-elements' ); ?>" data-label-remove="<?php echo esc_attr__( 'In Compare', 'gradientthemes-frontpage-elements' ); ?>"><?php echo esc_html__( 'Compare', 'gradientthemes-frontpage-elements' ); ?></span>
		</button>
	</div>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'gradientthemes_fpe_single_product_wishlist_compare_buttons', 35 );

/**
 * Render Wishlist table/grid HTML for a given list of product IDs.
 *
 * @param int[] $ids Validated product IDs.
 * @return string HTML markup.
 */
function gradientthemes_fpe_render_wishlist_items_html( $ids ) {
	$shop_url = class_exists( 'WooCommerce' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	if ( ! $shop_url ) {
		$shop_url = home_url( '/' );
	}

	if ( empty( $ids ) ) {
		ob_start();
		?>
		<div class="tb-wc-empty tb-organic-card">
			<div class="tb-wc-empty__icon" aria-hidden="true"><?php echo wp_kses( gradientthemes_fpe_wc_icon( 'heart' ), gradientthemes_fpe_svg_allowed_html() ); ?></div>
			<h2 class="tb-wc-empty__title"><?php echo esc_html__( 'Your wishlist is currently empty', 'gradientthemes-frontpage-elements' ); ?></h2>
			<p class="tb-wc-empty__text"><?php echo esc_html__( 'Save your favorite items here for easy access later.', 'gradientthemes-frontpage-elements' ); ?></p>
			<a class="button tb-btn tb-btn-primary" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Continue Shopping', 'gradientthemes-frontpage-elements' ); ?></a>
		</div>
		<?php
		return ob_get_clean();
	}

	$products       = array();
	$purchasable_ct = 0;
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( $product && $product->is_visible() && 'publish' === get_post_status( $product->get_id() ) ) {
			$products[] = $product;
			if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
				$purchasable_ct++;
			}
		}
	}

	if ( empty( $products ) ) {
		return gradientthemes_fpe_render_wishlist_items_html( array() );
	}

	ob_start();
	?>
	<div class="tb-wishlist-header">
		<p class="tb-wishlist-summary">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: number of products in wishlist */
					_n( '%d product in your wishlist', '%d products in your wishlist', count( $products ), 'gradientthemes-frontpage-elements' ),
					count( $products )
				)
			);
			?>
		</p>
		<div class="tb-wishlist-header__actions">
			<?php if ( $purchasable_ct > 0 ) : ?>
				<button type="button" class="button tb-btn tb-btn-primary tb-wishlist-add-all">
					<?php echo wp_kses( gradientthemes_fpe_wc_icon( 'cart' ), gradientthemes_fpe_svg_allowed_html() ); ?>
					<span><?php echo esc_html__( 'Add All to Cart', 'gradientthemes-frontpage-elements' ); ?></span>
				</button>
			<?php endif; ?>
			<a class="button tb-btn tb-btn-outline" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Continue Shopping', 'gradientthemes-frontpage-elements' ); ?></a>
		</div>
	</div>

	<div class="tb-wishlist-table-wrap tb-organic-card">
		<table class="tb-wishlist-table shop_table">
			<thead>
				<tr>
					<th class="tb-wl-col-remove"><span class="screen-reader-text"><?php echo esc_html__( 'Remove', 'gradientthemes-frontpage-elements' ); ?></span></th>
					<th class="tb-wl-col-thumb"><span class="screen-reader-text"><?php echo esc_html__( 'Image', 'gradientthemes-frontpage-elements' ); ?></span></th>
					<th class="tb-wl-col-name"><?php echo esc_html__( 'Product', 'gradientthemes-frontpage-elements' ); ?></th>
					<th class="tb-wl-col-price"><?php echo esc_html__( 'Price', 'gradientthemes-frontpage-elements' ); ?></th>
					<th class="tb-wl-col-stock"><?php echo esc_html__( 'Stock Status', 'gradientthemes-frontpage-elements' ); ?></th>
					<th class="tb-wl-col-action"><?php echo esc_html__( 'Actions', 'gradientthemes-frontpage-elements' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $products as $product ) :
					$pid      = $product->get_id();
					$name     = $product->get_name();
					$link     = $product->get_permalink();
					$in_stock = $product->is_in_stock();
					?>
					<tr class="tb-wishlist-row" data-product-id="<?php echo esc_attr( $pid ); ?>">
						<td class="tb-wl-col-remove" data-title="<?php echo esc_attr__( 'Remove', 'gradientthemes-frontpage-elements' ); ?>">
							<button type="button" class="tb-reset-btn tb-wishlist-remove" data-product-id="<?php echo esc_attr( $pid ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Remove %s from wishlist', 'gradientthemes-frontpage-elements' ), $name ) ); ?>" title="<?php echo esc_attr__( 'Remove', 'gradientthemes-frontpage-elements' ); ?>">
								<?php echo wp_kses( gradientthemes_fpe_wc_icon( 'close' ), gradientthemes_fpe_svg_allowed_html() ); ?>
							</button>
						</td>
						<td class="tb-wl-col-thumb">
							<a href="<?php echo esc_url( $link ); ?>" class="tb-wishlist-thumb-link">
								<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'tb-wishlist-thumb', 'loading' => 'lazy', 'decoding' => 'async' ) ) ); ?>
							</a>
						</td>
						<td class="tb-wl-col-name" data-title="<?php echo esc_attr__( 'Product', 'gradientthemes-frontpage-elements' ); ?>">
							<a class="tb-wishlist-product-name" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $name ); ?></a>
							<?php if ( $product->get_rating_count() > 0 ) : ?>
								<div class="tb-pcard__rating">
									<?php echo wp_kses_post( wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ) ); ?>
								</div>
							<?php endif; ?>
						</td>
						<td class="tb-wl-col-price price" data-title="<?php echo esc_attr__( 'Price', 'gradientthemes-frontpage-elements' ); ?>">
							<?php echo wp_kses_post( $product->get_price_html() ); ?>
						</td>
						<td class="tb-wl-col-stock" data-title="<?php echo esc_attr__( 'Stock Status', 'gradientthemes-frontpage-elements' ); ?>">
							<?php if ( $in_stock ) : ?>
								<span class="tb-stock-badge is-in-stock"><?php echo esc_html__( 'In Stock', 'gradientthemes-frontpage-elements' ); ?></span>
							<?php else : ?>
								<span class="tb-stock-badge is-out-of-stock"><?php echo esc_html__( 'Out of Stock', 'gradientthemes-frontpage-elements' ); ?></span>
							<?php endif; ?>
						</td>
						<td class="tb-wl-col-action" data-title="<?php echo esc_attr__( 'Actions', 'gradientthemes-frontpage-elements' ); ?>">
							<?php echo wp_kses( gradientthemes_fpe_wc_atc_button( $product, 'tb-wishlist-atc' ), gradientthemes_fpe_html_allowed_html() ); ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * AJAX Handler: Sync wishlist (merge or update for logged-in user, or validate IDs for guest).
 */
function gradientthemes_fpe_ajax_wishlist_sync() {
	check_ajax_referer( 'horizon_store_wc_nonce', 'nonce' );

	if ( ! class_exists( 'WooCommerce' ) ) {
		wp_send_json_error();
	}

	$mode       = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'set';
	$raw_ids    = isset( $_POST['ids'] ) ? wp_unslash( $_POST['ids'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$client_ids = gradientthemes_fpe_sanitize_product_ids( $raw_ids );

	if ( is_user_logged_in() ) {
		$user_id  = get_current_user_id();
		$user_ids = gradientthemes_fpe_get_user_wishlist( $user_id );

		if ( 'merge' === $mode ) {
			$final_ids = array_values( array_unique( array_merge( $user_ids, $client_ids ) ) );
		} else {
			$final_ids = $client_ids;
		}
		$final_ids = gradientthemes_fpe_save_user_wishlist( $user_id, $final_ids );
	} else {
		$final_ids = $client_ids;
	}

	wp_send_json_success(
		array(
			'ids'   => $final_ids,
			'count' => count( $final_ids ),
		)
	);
}
add_action( 'wp_ajax_gradientthemes_fpe_wishlist_sync', 'gradientthemes_fpe_ajax_wishlist_sync' );
add_action( 'wp_ajax_nopriv_gradientthemes_fpe_wishlist_sync', 'gradientthemes_fpe_ajax_wishlist_sync' );

/**
 * Build compact preview item metadata for the header Wishlist hover popup.
 *
 * @param int[] $ids Validated product IDs.
 * @return array
 */
function gradientthemes_fpe_get_wishlist_preview_items( $ids ) {
	$items = array();
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( ! $product || ! $product->is_visible() || 'publish' !== get_post_status( $product->get_id() ) ) {
			continue;
		}
		$image_id  = $product->get_image_id();
		$thumb_url = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_gallery_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' );
		$items[]   = array(
			'id'       => $product->get_id(),
			'name'     => $product->get_name(),
			'url'      => $product->get_permalink(),
			'thumb'    => esc_url_raw( $thumb_url ),
			'price'    => wp_kses_post( $product->get_price_html() ),
			'in_stock' => (bool) $product->is_in_stock(),
			'simple'   => (bool) ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ),
		);
	}
	return $items;
}

/**
 * AJAX Handler: Load Wishlist hover popup preview items.
 */
function gradientthemes_fpe_ajax_wishlist_preview() {
	check_ajax_referer( 'horizon_store_wc_nonce', 'nonce' );

	if ( ! class_exists( 'WooCommerce' ) ) {
		wp_send_json_error();
	}

	$raw_ids    = isset( $_POST['ids'] ) ? wp_unslash( $_POST['ids'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$client_ids = gradientthemes_fpe_sanitize_product_ids( $raw_ids );

	if ( is_user_logged_in() ) {
		$user_ids = gradientthemes_fpe_get_user_wishlist( get_current_user_id() );
		$ids      = gradientthemes_fpe_sanitize_product_ids( array_values( array_unique( array_merge( $user_ids, $client_ids ) ) ) );
	} else {
		$ids = $client_ids;
	}

	wp_send_json_success(
		array(
			'ids'   => $ids,
			'count' => count( $ids ),
			'items' => gradientthemes_fpe_get_wishlist_preview_items( $ids ),
		)
	);
}
add_action( 'wp_ajax_gradientthemes_fpe_wishlist_preview', 'gradientthemes_fpe_ajax_wishlist_preview' );
add_action( 'wp_ajax_nopriv_gradientthemes_fpe_wishlist_preview', 'gradientthemes_fpe_ajax_wishlist_preview' );

/**
 * AJAX Handler: Render the Wishlist page HTML for the current product IDs.
 */
function gradientthemes_fpe_ajax_wishlist_load() {
	check_ajax_referer( 'horizon_store_wc_nonce', 'nonce' );

	if ( ! class_exists( 'WooCommerce' ) ) {
		wp_send_json_error();
	}

	$raw_ids    = isset( $_POST['ids'] ) ? wp_unslash( $_POST['ids'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$client_ids = gradientthemes_fpe_sanitize_product_ids( $raw_ids );

	if ( is_user_logged_in() ) {
		$user_id  = get_current_user_id();
		$mode     = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'merge';
		$user_ids = gradientthemes_fpe_get_user_wishlist( $user_id );
		if ( 'merge' === $mode ) {
			$ids = array_values( array_unique( array_merge( $user_ids, $client_ids ) ) );
			$ids = gradientthemes_fpe_save_user_wishlist( $user_id, $ids );
		} else {
			$ids = gradientthemes_fpe_save_user_wishlist( $user_id, $client_ids );
		}
	} else {
		$ids = $client_ids;
	}

	wp_send_json_success(
		array(
			'ids'   => $ids,
			'count' => count( $ids ),
			'html'  => gradientthemes_fpe_render_wishlist_items_html( $ids ),
		)
	);
}
add_action( 'wp_ajax_gradientthemes_fpe_wishlist_load', 'gradientthemes_fpe_ajax_wishlist_load' );
add_action( 'wp_ajax_nopriv_gradientthemes_fpe_wishlist_load', 'gradientthemes_fpe_ajax_wishlist_load' );

/**
 * AJAX Handler: "Add All to Cart" from Wishlist.
 */
function gradientthemes_fpe_ajax_wishlist_add_all() {
	check_ajax_referer( 'horizon_store_wc_nonce', 'nonce' );

	if ( ! class_exists( 'WooCommerce' ) || ! WC()->cart ) {
		wp_send_json_error();
	}

	$raw_ids = isset( $_POST['ids'] ) ? wp_unslash( $_POST['ids'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$ids     = gradientthemes_fpe_sanitize_product_ids( $raw_ids );
	$added   = 0;

	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( $product && $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
			$result = WC()->cart->add_to_cart( $id, 1 );
			if ( $result ) {
				$added++;
			}
		}
	}

	$fragments = apply_filters( 'woocommerce_add_to_cart_fragments', array() );

	wp_send_json_success(
		array(
			'added'     => $added,
			'fragments' => $fragments,
			'cart_hash' => WC()->cart->get_cart_hash(),
			'message'   => $added > 0
				? sprintf(
					/* translators: %d: number of products added to cart */
					_n( 'Added %d item to your basket.', 'Added %d items to your basket.', $added, 'gradientthemes-frontpage-elements' ),
					$added
				)
				: esc_html__( 'No simple in-stock items could be added automatically.', 'gradientthemes-frontpage-elements' ),
		)
	);
}
add_action( 'wp_ajax_gradientthemes_fpe_wishlist_add_all', 'gradientthemes_fpe_ajax_wishlist_add_all' );
add_action( 'wp_ajax_nopriv_gradientthemes_fpe_wishlist_add_all', 'gradientthemes_fpe_ajax_wishlist_add_all' );

/**
 * Enqueue front-end Wishlist & Compare assets from the plugin directory.
 */
function gradientthemes_fpe_wishlist_compare_assets() {
	if ( is_admin() || ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	$css_path = GRADIENTTHEMES_FPE_DIR . 'assets/css/wishlist-compare.css';
	$js_path  = GRADIENTTHEMES_FPE_DIR . 'assets/js/wishlist-compare.js';

	if ( file_exists( $css_path ) ) {
		$css_deps = array();
		if ( wp_style_is( 'horizon-store-style', 'registered' ) ) {
			$css_deps[] = 'horizon-store-style';
		}
		if ( wp_style_is( 'horizon-store-product-card', 'registered' ) ) {
			$css_deps[] = 'horizon-store-product-card';
		}
		wp_enqueue_style(
			'horizon-store-wishlist-compare',
			GRADIENTTHEMES_FPE_URI . 'assets/css/wishlist-compare.css',
			$css_deps,
			filemtime( $css_path )
		);
	}

	if ( file_exists( $js_path ) ) {
		wp_enqueue_script(
			'horizon-store-wishlist-compare',
			GRADIENTTHEMES_FPE_URI . 'assets/js/wishlist-compare.js',
			array(),
			filemtime( $js_path ),
			true
		);

		$user_wishlist = is_user_logged_in() ? gradientthemes_fpe_get_user_wishlist() : array();

		wp_localize_script(
			'horizon-store-wishlist-compare',
			'horizonStoreWishlistCompareParams',
			array(
				'ajaxUrl'         => esc_url( admin_url( 'admin-ajax.php' ) ),
				'nonce'           => wp_create_nonce( 'horizon_store_wc_nonce' ),
				'isLoggedIn'      => is_user_logged_in(),
				'serverWishlist'  => $user_wishlist,
				'wishlistPageUrl' => esc_url( gradientthemes_fpe_get_wishlist_page_url() ),
				'comparePageUrl'  => esc_url( function_exists( 'gradientthemes_fpe_get_compare_page_url' ) ? gradientthemes_fpe_get_compare_page_url() : home_url( '/compare/' ) ),
				'shopUrl'         => esc_url( wc_get_page_permalink( 'shop' ) ?: home_url( '/' ) ),
				'compareMax'      => defined( 'GRADIENTTHEMES_FPE_COMPARE_MAX' ) ? GRADIENTTHEMES_FPE_COMPARE_MAX : 10,
				'i18n'            => array(
					'addWishlist'        => __( 'Add to wishlist', 'gradientthemes-frontpage-elements' ),
					'removeWishlist'     => __( 'Remove from wishlist', 'gradientthemes-frontpage-elements' ),
					'inWishlist'         => __( 'In Wishlist', 'gradientthemes-frontpage-elements' ),
					'addWishlistText'    => __( 'Add to Wishlist', 'gradientthemes-frontpage-elements' ),
					'addedWishlist'      => __( 'Added to wishlist', 'gradientthemes-frontpage-elements' ),
					'removedWishlist'    => __( 'Removed', 'gradientthemes-frontpage-elements' ),
					'addCompare'         => __( 'Add to compare', 'gradientthemes-frontpage-elements' ),
					'removeCompare'      => __( 'Remove from compare', 'gradientthemes-frontpage-elements' ),
					'inCompare'          => __( 'In Compare', 'gradientthemes-frontpage-elements' ),
					'addCompareText'     => __( 'Compare', 'gradientthemes-frontpage-elements' ),
					'addedCompare'       => __( 'Added to compare', 'gradientthemes-frontpage-elements' ),
					'removedCompare'     => __( 'Removed from compare', 'gradientthemes-frontpage-elements' ),
					'compareLimit'       => __( 'You can compare up to 10 products', 'gradientthemes-frontpage-elements' ),
					'compareNow'         => __( 'Compare now', 'gradientthemes-frontpage-elements' ),
					'clearAll'           => __( 'Clear all', 'gradientthemes-frontpage-elements' ),
					'wishlistTitle'      => __( 'Your Wishlist', 'gradientthemes-frontpage-elements' ),
					'compareTitle'       => __( 'Compare Products', 'gradientthemes-frontpage-elements' ),
					'emptyWishlistTitle' => __( 'Your wishlist is empty', 'gradientthemes-frontpage-elements' ),
					'emptyWishlistText'  => __( 'Save products you love to find them here anytime.', 'gradientthemes-frontpage-elements' ),
					'emptyCompareTitle'  => __( 'No products to compare', 'gradientthemes-frontpage-elements' ),
					'emptyCompareText'   => __( 'Add products to compare features side by side.', 'gradientthemes-frontpage-elements' ),
					'viewWishlist'       => __( 'View Wishlist', 'gradientthemes-frontpage-elements' ),
					'addAllToCart'       => __( 'Add All to Cart', 'gradientthemes-frontpage-elements' ),
					'browseProducts'     => __( 'Browse Products', 'gradientthemes-frontpage-elements' ),
					'compareHintOne'     => __( 'Add 1 more product to compare side by side.', 'gradientthemes-frontpage-elements' ),
					'inStock'            => __( 'In Stock', 'gradientthemes-frontpage-elements' ),
					'outOfStock'         => __( 'Out of Stock', 'gradientthemes-frontpage-elements' ),
					'loading'            => __( 'Loading…', 'gradientthemes-frontpage-elements' ),
					'removeItem'         => __( 'Remove item', 'gradientthemes-frontpage-elements' ),
					'error'              => __( 'Something went wrong. Please try again.', 'gradientthemes-frontpage-elements' ),
				),
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'gradientthemes_fpe_wishlist_compare_assets', 25 );

/**
 * Output accessible toast notification container in wp_footer.
 */
function gradientthemes_fpe_wishlist_compare_footer_ui() {
	if ( is_admin() || ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	?>
	<div id="tb-wc-toast-region" class="tb-wc-toast-region" role="status" aria-live="polite" aria-atomic="true"></div>
	<?php
}
add_action( 'wp_footer', 'gradientthemes_fpe_wishlist_compare_footer_ui', 20 );
