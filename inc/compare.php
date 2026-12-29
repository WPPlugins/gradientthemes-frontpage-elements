<?php
/**
 * Gradient Front Page Elements - Lightweight WooCommerce Product Compare (No jQuery)
 *
 * Styles (`assets/css/wishlist-compare.css`) and JS (`assets/js/wishlist-compare.js`)
 * remain in the active theme and are enqueued from the theme directory.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GRADIENTTHEMES_FPE_COMPARE_MAX' ) ) {
	define( 'GRADIENTTHEMES_FPE_COMPARE_MAX', 10 );
}

/**
 * Get the Compare page URL (looks up a page using the Compare template or "compare" slug).
 *
 * @return string
 */
function gradientthemes_fpe_get_compare_page_url() {
	static $cached_url = null;
	if ( null !== $cached_url ) {
		return $cached_url;
	}

	$pages = get_pages(
		array(
			'meta_key'   => '_wp_page_template',
			'meta_value' => 'page-compare.php',
			'number'     => 1,
		)
	);
	if ( ! empty( $pages ) && 'publish' === $pages[0]->post_status ) {
		$cached_url = get_permalink( $pages[0]->ID );
		return $cached_url;
	}
	$page = get_page_by_path( 'compare' );
	if ( $page && 'publish' === $page->post_status ) {
		$cached_url = get_permalink( $page );
		return $cached_url;
	}
	$cached_url = home_url( '/compare/' );
	return $cached_url;
}

/**
 * Render the Compare page container (populated via AJAX from localStorage).
 *
 * @return string HTML markup.
 */
function gradientthemes_fpe_compare_container_markup() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return '';
	}
	$shop_url = wc_get_page_permalink( 'shop' );
	if ( ! $shop_url ) {
		$shop_url = home_url( '/' );
	}
	ob_start();
	?>
	<div class="tb-compare-page tb-wc-list-view" data-tb-compare-page data-shop-url="<?php echo esc_url( $shop_url ); ?>">
		<div class="tb-wc-loading" aria-live="polite">
			<span class="tb-spinner" aria-hidden="true"></span>
			<span class="screen-reader-text"><?php echo esc_html__( 'Loading product comparison…', 'gradientthemes-frontpage-elements' ); ?></span>
		</div>
		<noscript>
			<div class="tb-wc-empty tb-organic-card">
				<p><?php echo esc_html__( 'Please enable JavaScript to compare products.', 'gradientthemes-frontpage-elements' ); ?></p>
				<a class="button tb-btn tb-btn-primary" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Browse Products', 'gradientthemes-frontpage-elements' ); ?></a>
			</div>
		</noscript>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'gradientthemes_fpe_compare', 'gradientthemes_fpe_compare_container_markup' );

/**
 * Automatically inject the Compare container on the "compare" page if the shortcode is not present.
 *
 * @param string $content Page content.
 * @return string
 */
function gradientthemes_fpe_compare_page_content( $content ) {
	if ( ! is_page( 'compare' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( false !== strpos( $content, 'data-tb-compare-page' ) || has_shortcode( $content, 'gradientthemes_fpe_compare' ) ) {
		return $content;
	}
	return $content . gradientthemes_fpe_compare_container_markup();
}
add_filter( 'the_content', 'gradientthemes_fpe_compare_page_content' );

/**
 * Check whether an array of normalized plain-text values differs across products.
 *
 * @param string[] $values Normalized values.
 * @return bool
 */
function gradientthemes_fpe_compare_values_differ( $values ) {
	if ( count( $values ) < 2 ) {
		return false;
	}
	$normalized = array_map(
		function ( $v ) {
			return strtolower( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $v ) ) ) );
		},
		$values
	);
	return count( array_unique( $normalized ) ) > 1;
}

/**
 * Collect all product attributes across an array of WC_Product instances.
 *
 * @param WC_Product[] $products Products list.
 * @return array
 */
function gradientthemes_fpe_collect_compared_attributes( $products ) {
	$all_attributes = array();

	foreach ( $products as $product ) {
		$pid   = $product->get_id();
		$attrs = $product->get_attributes();
		if ( empty( $attrs ) ) {
			continue;
		}
		foreach ( $attrs as $attr_key => $attribute ) {
			if ( ! is_object( $attribute ) ) {
				continue;
			}
			$label = wc_attribute_label( $attribute->get_name(), $product );
			$value = $product->get_attribute( $attribute->get_name() );
			if ( '' === trim( $value ) ) {
				continue;
			}
			if ( ! isset( $all_attributes[ $attr_key ] ) ) {
				$all_attributes[ $attr_key ] = array(
					'label'  => $label,
					'values' => array(),
				);
			}
			$all_attributes[ $attr_key ]['values'][ $pid ] = $value;
		}
	}

	return $all_attributes;
}

/**
 * Build the responsive Compare Table HTML for the given product IDs.
 *
 * @param int[] $ids Validated product IDs (max 10).
 * @return string HTML markup.
 */
function gradientthemes_fpe_render_compare_table_html( $ids ) {
	$shop_url = class_exists( 'WooCommerce' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	if ( ! $shop_url ) {
		$shop_url = home_url( '/' );
	}

	$products = array();
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( $product && $product->is_visible() && 'publish' === get_post_status( $product->get_id() ) ) {
			$products[] = $product;
		}
	}

	if ( empty( $products ) ) {
		ob_start();
		?>
		<div class="tb-wc-empty tb-organic-card">
			<div class="tb-wc-empty__icon" aria-hidden="true"><?php echo wp_kses( gradientthemes_fpe_wc_icon( 'compare' ), gradientthemes_fpe_svg_allowed_html() ); ?></div>
			<h2 class="tb-wc-empty__title"><?php echo esc_html__( 'No products selected for comparison', 'gradientthemes-frontpage-elements' ); ?></h2>
			<p class="tb-wc-empty__text"><?php echo esc_html__( 'Click the compare icon on any product card or product page to compare specifications side by side.', 'gradientthemes-frontpage-elements' ); ?></p>
			<a class="button tb-btn tb-btn-primary" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Browse Products', 'gradientthemes-frontpage-elements' ); ?></a>
		</div>
		<?php
		return ob_get_clean();
	}

	$show_sku   = (bool) apply_filters( 'gradientthemes_fpe_compare_show_sku', false );
	$prices     = array();
	$ratings    = array();
	$stocks     = array();
	$descs      = array();
	$skus       = array();
	$weights    = array();
	$dimensions = array();

	foreach ( $products as $p ) {
		$pid                = $p->get_id();
		$prices[ $pid ]     = $p->get_price_html();
		$avg_rating         = (float) $p->get_average_rating();
		$ratings[ $pid ]    = $avg_rating > 0
			? wc_get_rating_html( $avg_rating, $p->get_rating_count() ) . ' <span class="tb-compare-rating-num">(' . esc_html( $p->get_review_count() ) . ')</span>'
			: '<span class="tb-compare-na">&mdash;</span>';
		$stocks[ $pid ]     = $p->is_in_stock()
			? '<span class="tb-stock-badge is-in-stock">' . esc_html__( 'In Stock', 'gradientthemes-frontpage-elements' ) . '</span>'
			: '<span class="tb-stock-badge is-out-of-stock">' . esc_html__( 'Out of Stock', 'gradientthemes-frontpage-elements' ) . '</span>';
		$short_desc         = $p->get_short_description();
		$descs[ $pid ]      = '' !== trim( wp_strip_all_tags( $short_desc ) )
			? wp_kses_post( wp_trim_words( wp_strip_all_tags( $short_desc ), 28 ) )
			: '<span class="tb-compare-na">&mdash;</span>';
		if ( $show_sku ) {
			$skus[ $pid ] = '' !== (string) $p->get_sku()
				? esc_html( $p->get_sku() )
				: '<span class="tb-compare-na">&mdash;</span>';
		}
		$weights[ $pid ]    = $p->has_weight()
			? esc_html( wc_format_weight( $p->get_weight() ) )
			: '<span class="tb-compare-na">&mdash;</span>';
		$dims_formatted     = wc_format_dimensions( $p->get_dimensions( false ) );
		$dimensions[ $pid ] = ( $p->has_dimensions() && '' !== trim( $dims_formatted ) && __( 'N/A', 'gradientthemes-frontpage-elements' ) !== $dims_formatted )
			? esc_html( $dims_formatted )
			: '<span class="tb-compare-na">&mdash;</span>';
	}

	$merged_attributes = gradientthemes_fpe_collect_compared_attributes( $products );

	$rows = array(
		'price'      => array(
			'label'  => __( 'Price', 'gradientthemes-frontpage-elements' ),
			'values' => $prices,
			'diff'   => gradientthemes_fpe_compare_values_differ( $prices ),
		),
		'rating'     => array(
			'label'  => __( 'Rating', 'gradientthemes-frontpage-elements' ),
			'values' => $ratings,
			'diff'   => gradientthemes_fpe_compare_values_differ( $ratings ),
		),
		'stock'      => array(
			'label'  => __( 'Stock Status', 'gradientthemes-frontpage-elements' ),
			'values' => $stocks,
			'diff'   => gradientthemes_fpe_compare_values_differ( $stocks ),
		),
		'desc'       => array(
			'label'  => __( 'Description', 'gradientthemes-frontpage-elements' ),
			'values' => $descs,
			'diff'   => gradientthemes_fpe_compare_values_differ( $descs ),
		),
		'weight'     => array(
			'label'  => __( 'Weight', 'gradientthemes-frontpage-elements' ),
			'values' => $weights,
			'diff'   => gradientthemes_fpe_compare_values_differ( $weights ),
		),
		'dimensions' => array(
			'label'  => __( 'Dimensions', 'gradientthemes-frontpage-elements' ),
			'values' => $dimensions,
			'diff'   => gradientthemes_fpe_compare_values_differ( $dimensions ),
		),
	);

	if ( $show_sku ) {
		$rows['sku'] = array(
			'label'  => __( 'SKU', 'gradientthemes-frontpage-elements' ),
			'values' => $skus,
			'diff'   => gradientthemes_fpe_compare_values_differ( $skus ),
		);
	}

	foreach ( $merged_attributes as $attr_key => $attr_data ) {
		$attr_values = array();
		foreach ( $products as $p ) {
			$pid                 = $p->get_id();
			$attr_values[ $pid ] = isset( $attr_data['values'][ $pid ] )
				? esc_html( $attr_data['values'][ $pid ] )
				: '<span class="tb-compare-na">&mdash;</span>';
		}
		$rows[ 'attr_' . $attr_key ] = array(
			'label'  => $attr_data['label'],
			'values' => $attr_values,
			'diff'   => gradientthemes_fpe_compare_values_differ( $attr_values ),
		);
	}

	ob_start();
	?>
	<div class="tb-compare-header">
		<div class="tb-compare-header__left">
			<p class="tb-compare-summary">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of compared products */
						_n( 'Comparing %d product', 'Comparing %d products', count( $products ), 'gradientthemes-frontpage-elements' ),
						count( $products )
					)
				);
				?>
			</p>
			<?php if ( count( $products ) > 1 ) : ?>
				<label class="tb-compare-diff-toggle">
					<input type="checkbox" class="tb-compare-diff-checkbox" />
					<span><?php echo esc_html__( 'Show only differences', 'gradientthemes-frontpage-elements' ); ?></span>
				</label>
			<?php endif; ?>
		</div>
		<div class="tb-compare-header__actions">
			<button type="button" class="button tb-btn tb-btn-outline tb-compare-clear-all"><?php echo esc_html__( 'Clear All', 'gradientthemes-frontpage-elements' ); ?></button>
			<a class="button tb-btn tb-btn-primary" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html__( 'Browse Products', 'gradientthemes-frontpage-elements' ); ?></a>
		</div>
	</div>

	<div class="tb-compare-table-outer tb-organic-card">
		<div class="tb-compare-table-scroll" tabindex="0" role="region" aria-label="<?php echo esc_attr__( 'Product Comparison Table', 'gradientthemes-frontpage-elements' ); ?>">
			<table class="tb-compare-table">
				<thead>
					<tr class="tb-compare-row tb-compare-row--product">
						<th class="tb-compare-feature-col"><?php echo esc_html__( 'Product', 'gradientthemes-frontpage-elements' ); ?></th>
						<?php
						foreach ( $products as $p ) :
							$pid  = $p->get_id();
							$name = $p->get_name();
							$link = $p->get_permalink();
							?>
							<td class="tb-compare-product-col" data-product-id="<?php echo esc_attr( $pid ); ?>">
								<div class="tb-compare-product-head">
									<button type="button" class="tb-reset-btn tb-compare-remove" data-product-id="<?php echo esc_attr( $pid ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Remove %s from comparison', 'gradientthemes-frontpage-elements' ), $name ) ); ?>" title="<?php echo esc_attr__( 'Remove', 'gradientthemes-frontpage-elements' ); ?>">
										<?php echo wp_kses( gradientthemes_fpe_wc_icon( 'close' ), gradientthemes_fpe_svg_allowed_html() ); ?>
									</button>
									<a href="<?php echo esc_url( $link ); ?>" class="tb-compare-thumb-link">
										<?php echo wp_kses_post( $p->get_image( 'woocommerce_thumbnail', array( 'class' => 'tb-compare-thumb', 'loading' => 'lazy', 'decoding' => 'async' ) ) ); ?>
									</a>
									<h3 class="tb-compare-product-title">
										<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $name ); ?></a>
									</h3>
								</div>
							</td>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row_key => $row ) : ?>
						<tr class="tb-compare-row tb-compare-row--<?php echo esc_attr( $row_key ); ?><?php echo $row['diff'] ? ' is-different' : ' is-same'; ?>">
							<th class="tb-compare-feature-col"><?php echo esc_html( $row['label'] ); ?></th>
							<?php foreach ( $products as $p ) : ?>
								<?php $pid = $p->get_id(); ?>
								<td class="tb-compare-product-col" data-product-id="<?php echo esc_attr( $pid ); ?>">
									<?php echo wp_kses_post( $row['values'][ $pid ] ); ?>
								</td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr class="tb-compare-row tb-compare-row--cart">
						<th class="tb-compare-feature-col"><?php echo esc_html__( 'Add to Cart', 'gradientthemes-frontpage-elements' ); ?></th>
						<?php foreach ( $products as $p ) : ?>
							<?php $pid = $p->get_id(); ?>
							<td class="tb-compare-product-col" data-product-id="<?php echo esc_attr( $pid ); ?>">
								<?php echo wp_kses( gradientthemes_fpe_wc_atc_button( $p, 'tb-compare-atc' ), gradientthemes_fpe_html_allowed_html() ); ?>
							</td>
						<?php endforeach; ?>
					</tr>
				</tfoot>
			</table>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Build compact JSON items for the Compare hover popup (id, name, url, thumb, price, in_stock).
 *
 * @param int[] $ids Validated product IDs.
 * @return array
 */
function gradientthemes_fpe_get_compare_bar_items( $ids ) {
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
		);
	}
	return $items;
}

/**
 * AJAX Handler: Load Compare Table HTML & Hover Popup metadata.
 */
function gradientthemes_fpe_ajax_compare_load() {
	check_ajax_referer( 'horizon_store_wc_nonce', 'nonce' );

	if ( ! class_exists( 'WooCommerce' ) ) {
		wp_send_json_error();
	}

	$raw_ids    = isset( $_POST['ids'] ) ? wp_unslash( $_POST['ids'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$ids        = gradientthemes_fpe_sanitize_product_ids( $raw_ids, GRADIENTTHEMES_FPE_COMPARE_MAX );
	$need_table = ! empty( $_POST['render_table'] );

	$response = array(
		'ids'   => $ids,
		'count' => count( $ids ),
		'items' => gradientthemes_fpe_get_compare_bar_items( $ids ),
	);

	if ( $need_table ) {
		$response['html'] = gradientthemes_fpe_render_compare_table_html( $ids );
	}

	wp_send_json_success( $response );
}
add_action( 'wp_ajax_gradientthemes_fpe_compare_load', 'gradientthemes_fpe_ajax_compare_load' );
add_action( 'wp_ajax_nopriv_gradientthemes_fpe_compare_load', 'gradientthemes_fpe_ajax_compare_load' );
