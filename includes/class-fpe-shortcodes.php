<?php
/**
 * Shortcodes registration and rendering for FrontPage Elements.
 *
 * Supported shortcodes:
 * - [gradientthemes_frontpage_elements_post_slider count="3" category=""]
 * - [gradientthemes_frontpage_elements_services count="3" columns="3"]
 * - [gradientthemes_frontpage_elements_team count="4" columns="4"]
 * - [gradientthemes_frontpage_elements_testimonials count="3" columns="3"]
 * - [gradientthemes_frontpage_elements_faq count="6"]
 *
 * @package Gradientthemes_Frontpage_Elements
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gradientthemes_Frontpage_Elements_Shortcodes
 */
class Gradientthemes_Frontpage_Elements_Shortcodes {

	/**
	 * Track slider instance index for unique accessible IDs.
	 *
	 * @var int
	 */
	private static $slider_instance = 0;

	/**
	 * List of all shortcode tags registered by the plugin.
	 *
	 * @var array
	 */
	private static $shortcode_tags = array(
		'gradientthemes_frontpage_elements_post_slider',
		'gradientthemes_frontpage_elements_services',
		'gradientthemes_frontpage_elements_team',
		'gradientthemes_frontpage_elements_testimonials',
		'gradientthemes_frontpage_elements_faq',
	);

	/**
	 * Register all shortcodes.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'gradientthemes_frontpage_elements_post_slider', array( __CLASS__, 'render_post_slider' ) );
		add_shortcode( 'gradientthemes_frontpage_elements_services', array( __CLASS__, 'render_services' ) );
		add_shortcode( 'gradientthemes_frontpage_elements_team', array( __CLASS__, 'render_team' ) );
		add_shortcode( 'gradientthemes_frontpage_elements_testimonials', array( __CLASS__, 'render_testimonials' ) );
		add_shortcode( 'gradientthemes_frontpage_elements_faq', array( __CLASS__, 'render_faq' ) );
	}

	/**
	 * Check whether post content contains any FrontPage Elements shortcode.
	 *
	 * @param string $content Post content string.
	 * @return bool
	 */
	public static function content_has_shortcode( $content ) {
		if ( empty( $content ) || ! is_string( $content ) ) {
			return false;
		}

		foreach ( self::$shortcode_tags as $tag ) {
			if ( has_shortcode( $content, $tag ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Ensure frontend assets are enqueued whenever a shortcode renders.
	 *
	 * @return void
	 */
	private static function enqueue_assets() {
		wp_enqueue_style( 'gradientthemes-frontpage-elements-frontend' );
		wp_enqueue_script( 'gradientthemes-frontpage-elements-frontend' );
	}

	/**
	 * Clamp and sanitize column count between 1 and 4.
	 *
	 * @param mixed $columns Raw column attribute.
	 * @param int   $default Default column count.
	 * @return int
	 */
	private static function sanitize_columns( $columns, $default = 3 ) {
		$col = absint( $columns );
		if ( $col < 1 ) {
			$col = $default;
		}
		if ( $col > 4 ) {
			$col = 4;
		}
		return $col;
	}

	/**
	 * Sanitize item count with a sensible fallback and upper bound.
	 *
	 * @param mixed $count   Raw count attribute.
	 * @param int   $default Default item count.
	 * @return int
	 */
	private static function sanitize_count( $count, $default = 3 ) {
		$num = absint( $count );
		if ( $num < 1 ) {
			$num = $default;
		}
		if ( $num > 50 ) {
			$num = 50;
		}
		return $num;
	}

	/**
	 * Safely format rich post content without running unintended nested global filters.
	 *
	 * @param string $raw_content Raw post_content from database.
	 * @return string
	 */
	private static function format_post_content( $raw_content ) {
		if ( empty( $raw_content ) ) {
			return '';
		}
		$content = do_blocks( $raw_content );
		$content = wptexturize( $content );
		$content = wpautop( $content );
		$content = shortcode_unautop( $content );
		return $content;
	}

	/**
	 * Render [gradientthemes_frontpage_elements_post_slider count="3" category=""] shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_post_slider( $atts ) {
		self::enqueue_assets();

		$atts = shortcode_atts(
			array(
				'count'    => 3,
				'category' => '',
			),
			$atts,
			'gradientthemes_frontpage_elements_post_slider'
		);

		$count    = self::sanitize_count( $atts['count'], 3 );
		$category = sanitize_text_field( $atts['category'] );

		$query_args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $count,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		if ( '' !== $category ) {
			$query_args['category_name'] = $category;
		}

		$slider_query = new WP_Query( $query_args );

		if ( ! $slider_query->have_posts() ) {
			return '';
		}

		self::$slider_instance++;
		$slider_id   = 'gtfe-slider-' . absint( self::$slider_instance );
		$total_posts = (int) $slider_query->post_count;

		ob_start();
		?>
		<section
			id="<?php echo esc_attr( $slider_id ); ?>"
			class="gtfe-section gtfe-post-slider"
			role="region"
			aria-roledescription="<?php echo esc_attr__( 'carousel', 'gradientthemes-frontpage-elements' ); ?>"
			aria-label="<?php echo esc_attr__( 'Featured Posts Slider', 'gradientthemes-frontpage-elements' ); ?>"
			data-gtfe-slider
		>
			<div class="gtfe-slider-viewport">
				<div class="gtfe-slider-track" data-gtfe-slider-track>
					<?php
					$slide_index = 0;
					while ( $slider_query->have_posts() ) :
						$slider_query->the_post();
						$post_id      = get_the_ID();
						$is_active    = ( 0 === $slide_index );
						$slide_id     = $slider_id . '-slide-' . $slide_index;
						$has_thumb    = has_post_thumbnail( $post_id );
						$slide_class  = 'gtfe-slide' . ( $is_active ? ' is-active' : '' ) . ( $has_thumb ? ' has-thumbnail' : ' no-thumbnail' );
						$slide_label  = sprintf(
							/* translators: 1: current slide number, 2: total slides */
							__( 'Slide %1$d of %2$d', 'gradientthemes-frontpage-elements' ),
							$slide_index + 1,
							$total_posts
						);
						?>
						<article
							id="<?php echo esc_attr( $slide_id ); ?>"
							class="<?php echo esc_attr( $slide_class ); ?>"
							role="group"
							aria-roledescription="<?php echo esc_attr__( 'slide', 'gradientthemes-frontpage-elements' ); ?>"
							aria-label="<?php echo esc_attr( $slide_label ); ?>"
							aria-hidden="<?php echo esc_attr( $is_active ? 'false' : 'true' ); ?>"
							data-gtfe-slide="<?php echo esc_attr( (string) $slide_index ); ?>"
						>
							<?php if ( $has_thumb ) : ?>
								<div class="gtfe-slide-media">
									<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>" tabindex="<?php echo esc_attr( $is_active ? '0' : '-1' ); ?>">
										<?php
										echo wp_kses_post(
											get_the_post_thumbnail(
												$post_id,
												'large',
												array(
													'class'   => 'gtfe-slide-image',
													'loading' => 0 === $slide_index ? 'eager' : 'lazy',
												)
											)
										);
										?>
									</a>
								</div>
							<?php endif; ?>

							<div class="gtfe-slide-body">
								<div class="gtfe-slide-meta">
									<time class="gtfe-slide-date" datetime="<?php echo esc_attr( get_the_date( 'c', $post_id ) ); ?>">
										<?php echo esc_html( get_the_date( '', $post_id ) ); ?>
									</time>
								</div>

								<h3 class="gtfe-slide-title">
									<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>" tabindex="<?php echo esc_attr( $is_active ? '0' : '-1' ); ?>">
										<?php echo esc_html( get_the_title( $post_id ) ); ?>
									</a>
								</h3>

								<div class="gtfe-slide-excerpt">
									<p><?php echo esc_html( wp_trim_words( get_the_excerpt( $post_id ), 24, '…' ) ); ?></p>
								</div>

								<div class="gtfe-slide-actions">
									<a
										class="gtfe-button gtfe-slide-link"
										href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"
										tabindex="<?php echo esc_attr( $is_active ? '0' : '-1' ); ?>"
									>
										<?php echo esc_html__( 'Read More', 'gradientthemes-frontpage-elements' ); ?>
										<span class="screen-reader-text">
											<?php
											printf(
												/* translators: %s: post title */
												esc_html__( 'about %s', 'gradientthemes-frontpage-elements' ),
												esc_html( get_the_title( $post_id ) )
											);
											?>
										</span>
									</a>
								</div>
							</div>
						</article>
						<?php
						$slide_index++;
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>

			<?php if ( $total_posts > 1 ) : ?>
				<div class="gtfe-slider-controls">
					<button
						type="button"
						class="gtfe-slider-btn gtfe-slider-prev"
						aria-label="<?php echo esc_attr__( 'Previous slide', 'gradientthemes-frontpage-elements' ); ?>"
						data-gtfe-slider-prev
					>
						<span aria-hidden="true">&larr;</span>
					</button>

					<div class="gtfe-slider-dots" role="tablist" aria-label="<?php echo esc_attr__( 'Slide navigation', 'gradientthemes-frontpage-elements' ); ?>">
						<?php for ( $i = 0; $i < $total_posts; $i++ ) : ?>
							<?php
							$dot_active = ( 0 === $i );
							$dot_label  = sprintf(
								/* translators: %d: slide number */
								__( 'Go to slide %d', 'gradientthemes-frontpage-elements' ),
								$i + 1
							);
							?>
							<button
								type="button"
								class="gtfe-slider-dot<?php echo esc_attr( $dot_active ? ' is-active' : '' ); ?>"
								role="tab"
								aria-selected="<?php echo esc_attr( $dot_active ? 'true' : 'false' ); ?>"
								aria-controls="<?php echo esc_attr( $slider_id . '-slide-' . $i ); ?>"
								aria-label="<?php echo esc_attr( $dot_label ); ?>"
								data-gtfe-slider-dot="<?php echo esc_attr( (string) $i ); ?>"
							></button>
						<?php endfor; ?>
					</div>

					<button
						type="button"
						class="gtfe-slider-btn gtfe-slider-next"
						aria-label="<?php echo esc_attr__( 'Next slide', 'gradientthemes-frontpage-elements' ); ?>"
						data-gtfe-slider-next
					>
						<span aria-hidden="true">&rarr;</span>
					</button>
				</div>
			<?php endif; ?>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render [gradientthemes_frontpage_elements_services count="3" columns="3"] shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_services( $atts ) {
		self::enqueue_assets();

		$atts = shortcode_atts(
			array(
				'count'   => 3,
				'columns' => 3,
			),
			$atts,
			'gradientthemes_frontpage_elements_services'
		);

		$count   = self::sanitize_count( $atts['count'], 3 );
		$columns = self::sanitize_columns( $atts['columns'], 3 );

		$services_query = new WP_Query(
			array(
				'post_type'      => 'gtfe_service',
				'post_status'    => 'publish',
				'posts_per_page' => $count,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'no_found_rows'  => true,
			)
		);

		if ( ! $services_query->have_posts() ) {
			return '';
		}

		ob_start();
		?>
		<section class="gtfe-section gtfe-services">
			<div class="gtfe-grid gtfe-cols-<?php echo esc_attr( (string) $columns ); ?>">
				<?php
				while ( $services_query->have_posts() ) :
					$services_query->the_post();
					$post_id     = get_the_ID();
					$raw_content = get_post_field( 'post_content', $post_id );
					?>
					<article class="gtfe-card gtfe-service-card">
						<?php if ( has_post_thumbnail( $post_id ) ) : ?>
							<div class="gtfe-service-icon">
								<?php
								echo wp_kses_post(
									get_the_post_thumbnail(
										$post_id,
										'medium',
										array(
											'class'   => 'gtfe-service-image',
											'loading' => 'lazy',
										)
									)
								);
								?>
							</div>
						<?php endif; ?>

						<div class="gtfe-card-body">
							<h3 class="gtfe-card-title"><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
							<?php if ( ! empty( $raw_content ) ) : ?>
								<div class="gtfe-card-content">
									<?php echo wp_kses_post( self::format_post_content( $raw_content ) ); ?>
								</div>
							<?php endif; ?>
						</div>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render [gradientthemes_frontpage_elements_team count="4" columns="4"] shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_team( $atts ) {
		self::enqueue_assets();

		$atts = shortcode_atts(
			array(
				'count'   => 4,
				'columns' => 4,
			),
			$atts,
			'gradientthemes_frontpage_elements_team'
		);

		$count   = self::sanitize_count( $atts['count'], 4 );
		$columns = self::sanitize_columns( $atts['columns'], 4 );

		$team_query = new WP_Query(
			array(
				'post_type'      => 'gtfe_team',
				'post_status'    => 'publish',
				'posts_per_page' => $count,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'no_found_rows'  => true,
			)
		);

		if ( ! $team_query->have_posts() ) {
			return '';
		}

		ob_start();
		?>
		<section class="gtfe-section gtfe-team">
			<div class="gtfe-grid gtfe-cols-<?php echo esc_attr( (string) $columns ); ?>">
				<?php
				while ( $team_query->have_posts() ) :
					$team_query->the_post();
					$post_id     = get_the_ID();
					$role        = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : '';
					$raw_content = get_post_field( 'post_content', $post_id );
					?>
					<article class="gtfe-card gtfe-team-card">
						<?php if ( has_post_thumbnail( $post_id ) ) : ?>
							<div class="gtfe-team-photo-wrap">
								<?php
								echo wp_kses_post(
									get_the_post_thumbnail(
										$post_id,
										'medium',
										array(
											'class'   => 'gtfe-team-photo',
											'loading' => 'lazy',
										)
									)
								);
								?>
							</div>
						<?php endif; ?>

						<div class="gtfe-card-body">
							<h3 class="gtfe-card-title gtfe-team-name"><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>

							<?php if ( ! empty( $role ) ) : ?>
								<p class="gtfe-team-role"><?php echo esc_html( $role ); ?></p>
							<?php endif; ?>

							<?php if ( ! empty( $raw_content ) ) : ?>
								<div class="gtfe-card-content gtfe-team-bio">
									<?php echo wp_kses_post( self::format_post_content( $raw_content ) ); ?>
								</div>
							<?php endif; ?>
						</div>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render [gradientthemes_frontpage_elements_testimonials count="3" columns="3"] shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_testimonials( $atts ) {
		self::enqueue_assets();

		$atts = shortcode_atts(
			array(
				'count'   => 3,
				'columns' => 3,
			),
			$atts,
			'gradientthemes_frontpage_elements_testimonials'
		);

		$count   = self::sanitize_count( $atts['count'], 3 );
		$columns = self::sanitize_columns( $atts['columns'], 3 );

		$testimonials_query = new WP_Query(
			array(
				'post_type'      => 'gtfe_testimonial',
				'post_status'    => 'publish',
				'posts_per_page' => $count,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'no_found_rows'  => true,
			)
		);

		if ( ! $testimonials_query->have_posts() ) {
			return '';
		}

		ob_start();
		?>
		<section class="gtfe-section gtfe-testimonials">
			<div class="gtfe-grid gtfe-cols-<?php echo esc_attr( (string) $columns ); ?>">
				<?php
				while ( $testimonials_query->have_posts() ) :
					$testimonials_query->the_post();
					$post_id      = get_the_ID();
					$company_role = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : '';
					$raw_content  = get_post_field( 'post_content', $post_id );
					?>
					<figure class="gtfe-card gtfe-testimonial-card">
						<div class="gtfe-testimonial-quote-mark" aria-hidden="true">&ldquo;</div>

						<?php if ( ! empty( $raw_content ) ) : ?>
							<blockquote class="gtfe-testimonial-quote">
								<?php echo wp_kses_post( self::format_post_content( $raw_content ) ); ?>
							</blockquote>
						<?php endif; ?>

						<figcaption class="gtfe-testimonial-author">
							<?php if ( has_post_thumbnail( $post_id ) ) : ?>
								<div class="gtfe-testimonial-avatar-wrap">
									<?php
									echo wp_kses_post(
										get_the_post_thumbnail(
											$post_id,
											'thumbnail',
											array(
												'class'   => 'gtfe-testimonial-avatar',
												'loading' => 'lazy',
											)
										)
									);
									?>
								</div>
							<?php endif; ?>

							<div class="gtfe-testimonial-meta">
								<cite class="gtfe-testimonial-name"><?php echo esc_html( get_the_title( $post_id ) ); ?></cite>
								<?php if ( ! empty( $company_role ) ) : ?>
									<span class="gtfe-testimonial-company"><?php echo esc_html( $company_role ); ?></span>
								<?php endif; ?>
							</div>
						</figcaption>
					</figure>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render [gradientthemes_frontpage_elements_faq count="6"] shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_faq( $atts ) {
		self::enqueue_assets();

		$atts = shortcode_atts(
			array(
				'count' => 6,
			),
			$atts,
			'gradientthemes_frontpage_elements_faq'
		);

		$count = self::sanitize_count( $atts['count'], 6 );

		$faq_query = new WP_Query(
			array(
				'post_type'      => 'gtfe_faq',
				'post_status'    => 'publish',
				'posts_per_page' => $count,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'no_found_rows'  => true,
			)
		);

		if ( ! $faq_query->have_posts() ) {
			return '';
		}

		ob_start();
		?>
		<section class="gtfe-section gtfe-faq" data-gtfe-faq>
			<div class="gtfe-faq-list">
				<?php
				$faq_index = 0;
				while ( $faq_query->have_posts() ) :
					$faq_query->the_post();
					$post_id     = get_the_ID();
					$raw_content = get_post_field( 'post_content', $post_id );
					?>
					<details class="gtfe-faq-item" <?php echo 0 === $faq_index ? 'open' : ''; ?>>
						<summary class="gtfe-faq-question">
							<span class="gtfe-faq-question-text"><?php echo esc_html( get_the_title( $post_id ) ); ?></span>
							<span class="gtfe-faq-icon" aria-hidden="true"></span>
						</summary>
						<div class="gtfe-faq-answer">
							<?php echo wp_kses_post( self::format_post_content( $raw_content ) ); ?>
						</div>
					</details>
					<?php
					$faq_index++;
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}
