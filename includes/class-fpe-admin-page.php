<?php
/**
 * Admin dashboard reference page for FrontPage Elements.
 *
 * Adds a clean "FrontPage Elements" page under Tools in WordPress Admin displaying
 * each section's purpose, native field mapping, quick action links to view/add
 * items, and copy-ready shortcode examples.
 *
 * @package Gradientthemes_Frontpage_Elements
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gradientthemes_Frontpage_Elements_Admin_Page
 */
class Gradientthemes_Frontpage_Elements_Admin_Page {

	/**
	 * Page slug for FrontPage Elements admin page.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'gradientthemes-frontpage-elements';

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_styles' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( GRADIENTTHEMES_FRONTPAGE_ELEMENTS_PLUGIN_FILE ),
			array( __CLASS__, 'add_plugin_action_links' )
		);
	}

	/**
	 * Register admin page under the Tools menu.
	 *
	 * @return void
	 */
	public static function register_admin_menu() {
		add_management_page(
			__( 'FrontPage Elements', 'gradientthemes-frontpage-elements' ),
			__( 'FrontPage Elements', 'gradientthemes-frontpage-elements' ),
			'edit_posts',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_admin_page' )
		);
	}

	/**
	 * Add quick link to the shortcode guide on the Plugins screen.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array
	 */
	public static function add_plugin_action_links( $links ) {
		$guide_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'tools.php?page=' . self::PAGE_SLUG ) ),
			esc_html__( 'Shortcodes Guide', 'gradientthemes-frontpage-elements' )
		);
		array_unshift( $links, $guide_link );
		return $links;
	}

	/**
	 * Enqueue lightweight inline styles only on the FrontPage Elements admin page.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public static function enqueue_admin_styles( $hook_suffix ) {
		if ( 'tools_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		$custom_css = '
			.gtfe-admin-wrap { max-width: 1120px; margin-top: 20px; }
			.gtfe-admin-hero { background: #fff; border: 1px solid #dcdcde; border-left: 4px solid #2271b1; border-radius: 4px; padding: 20px 24px; margin-bottom: 24px; }
			.gtfe-admin-hero h1 { margin: 0 0 8px; padding: 0; font-size: 23px; font-weight: 600; }
			.gtfe-admin-hero p { margin: 0; color: #50575e; font-size: 14px; line-height: 1.6; }
			.gtfe-admin-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(480px, 1fr)); gap: 20px; }
			.gtfe-admin-card { background: #fff; border: 1px solid #dcdcde; border-radius: 4px; padding: 20px 24px; display: flex; flex-direction: column; justify-content: space-between; }
			.gtfe-admin-card-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; border-bottom: 1px solid #f0f0f1; padding-bottom: 12px; }
			.gtfe-admin-card-title { margin: 0; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
			.gtfe-admin-card-title .dashicons { color: #2271b1; }
			.gtfe-admin-badge { background: #f0f6fc; color: #2271b1; border: 1px solid #c5d9ed; border-radius: 3px; font-size: 12px; font-weight: 600; padding: 2px 8px; }
			.gtfe-admin-desc { color: #3c434a; margin: 0 0 14px; line-height: 1.55; }
			.gtfe-admin-mapping { background: #f6f7f7; border-radius: 4px; padding: 10px 14px; margin-bottom: 16px; font-size: 13px; }
			.gtfe-admin-mapping strong { display: block; margin-bottom: 6px; color: #1d2327; }
			.gtfe-admin-mapping ul { margin: 0; padding-left: 18px; }
			.gtfe-admin-mapping li { margin-bottom: 4px; color: #50575e; }
			.gtfe-admin-shortcode-box { margin-bottom: 16px; }
			.gtfe-admin-shortcode-box label { display: block; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: #646970; margin-bottom: 6px; }
			.gtfe-admin-code { display: block; background: #1d2327; color: #f0f0f1; padding: 10px 12px; border-radius: 4px; font-family: Consolas, Monaco, monospace; font-size: 13px; user-select: all; overflow-x: auto; }
			.gtfe-admin-params { font-size: 12.5px; color: #646970; margin: 8px 0 0; }
			.gtfe-admin-actions { display: flex; gap: 8px; flex-wrap: wrap; padding-top: 12px; border-top: 1px solid #f0f0f1; }
			@media (max-width: 782px) { .gtfe-admin-grid { grid-template-columns: 1fr; } }
		';

		wp_register_style( 'gradientthemes-frontpage-elements-admin-inline', false, array(), GRADIENTTHEMES_FRONTPAGE_ELEMENTS_VERSION );
		wp_enqueue_style( 'gradientthemes-frontpage-elements-admin-inline' );
		wp_add_inline_style( 'gradientthemes-frontpage-elements-admin-inline', $custom_css );
	}

	/**
	 * Retrieve published post count for a given post type.
	 *
	 * @param string $post_type Post type slug.
	 * @return int
	 */
	private static function get_published_count( $post_type ) {
		$counts = wp_count_posts( $post_type );
		if ( isset( $counts->publish ) ) {
			return (int) $counts->publish;
		}
		return 0;
	}

	/**
	 * Render the FrontPage Elements admin guide page.
	 *
	 * @return void
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'gradientthemes-frontpage-elements' ) );
		}

		$sections = array(
			array(
				'title'       => __( 'Post Slider', 'gradientthemes-frontpage-elements' ),
				'icon'        => 'dashicons-images-alt2',
				'post_type'   => 'post',
				'description' => __( 'Displays recent standard WordPress posts inside an accessible responsive carousel with keyboard arrows, previous/next buttons, and dot indicators.', 'gradientthemes-frontpage-elements' ),
				'mapping'     => array(
					__( 'Post Title → Slide Heading & Link', 'gradientthemes-frontpage-elements' ),
					__( 'Featured Image → Slide Visual Banner', 'gradientthemes-frontpage-elements' ),
					__( 'Excerpt / Content → Slide Summary Text', 'gradientthemes-frontpage-elements' ),
				),
				'shortcode'   => '[gradientthemes_frontpage_elements_post_slider count="3" category=""]',
				'params'      => __( 'Parameters: count (number of posts, default 3), category (optional category slug to filter posts).', 'gradientthemes-frontpage-elements' ),
				'add_url'     => admin_url( 'post-new.php' ),
				'add_label'   => __( 'Add New Post', 'gradientthemes-frontpage-elements' ),
				'list_url'    => admin_url( 'edit.php' ),
				'list_label'  => __( 'View All Posts', 'gradientthemes-frontpage-elements' ),
			),
			array(
				'title'       => __( 'Services Section', 'gradientthemes-frontpage-elements' ),
				'icon'        => 'dashicons-hammer',
				'post_type'   => 'gtfe_service',
				'description' => __( 'Showcases your core offerings or features in a clean responsive CSS grid.', 'gradientthemes-frontpage-elements' ),
				'mapping'     => array(
					__( 'Post Title → Service Name', 'gradientthemes-frontpage-elements' ),
					__( 'Featured Image → Service Icon or Illustration', 'gradientthemes-frontpage-elements' ),
					__( 'Editor Content → Service Description', 'gradientthemes-frontpage-elements' ),
					__( 'Order (Post Attributes) → Custom Display Order', 'gradientthemes-frontpage-elements' ),
				),
				'shortcode'   => '[gradientthemes_frontpage_elements_services count="3" columns="3"]',
				'params'      => __( 'Parameters: count (number of items, default 3), columns (1 to 4 desktop columns, default 3).', 'gradientthemes-frontpage-elements' ),
				'add_url'     => admin_url( 'post-new.php?post_type=gtfe_service' ),
				'add_label'   => __( 'Add New Service', 'gradientthemes-frontpage-elements' ),
				'list_url'    => admin_url( 'edit.php?post_type=gtfe_service' ),
				'list_label'  => __( 'Manage Services', 'gradientthemes-frontpage-elements' ),
			),
			array(
				'title'       => __( 'Team Section', 'gradientthemes-frontpage-elements' ),
				'icon'        => 'dashicons-groups',
				'post_type'   => 'gtfe_team',
				'description' => __( 'Introduces your team members with photos, job titles/roles, and short biographies.', 'gradientthemes-frontpage-elements' ),
				'mapping'     => array(
					__( 'Post Title → Team Member Name', 'gradientthemes-frontpage-elements' ),
					__( 'Featured Image → Member Portrait Photo', 'gradientthemes-frontpage-elements' ),
					__( 'Excerpt → Role / Position Title (e.g., "Lead Designer")', 'gradientthemes-frontpage-elements' ),
					__( 'Editor Content → Short Biography', 'gradientthemes-frontpage-elements' ),
				),
				'shortcode'   => '[gradientthemes_frontpage_elements_team count="4" columns="4"]',
				'params'      => __( 'Parameters: count (number of members, default 4), columns (1 to 4 desktop columns, default 4).', 'gradientthemes-frontpage-elements' ),
				'add_url'     => admin_url( 'post-new.php?post_type=gtfe_team' ),
				'add_label'   => __( 'Add Team Member', 'gradientthemes-frontpage-elements' ),
				'list_url'    => admin_url( 'edit.php?post_type=gtfe_team' ),
				'list_label'  => __( 'Manage Team', 'gradientthemes-frontpage-elements' ),
			),
			array(
				'title'       => __( 'Testimonials Section', 'gradientthemes-frontpage-elements' ),
				'icon'        => 'dashicons-format-quote',
				'post_type'   => 'gtfe_testimonial',
				'description' => __( 'Displays client reviews and social proof cards with quotes, avatars, and company roles.', 'gradientthemes-frontpage-elements' ),
				'mapping'     => array(
					__( 'Post Title → Client Name', 'gradientthemes-frontpage-elements' ),
					__( 'Excerpt → Client Company / Role (e.g., "CEO, Acme Inc.")', 'gradientthemes-frontpage-elements' ),
					__( 'Editor Content → Testimonial Quote', 'gradientthemes-frontpage-elements' ),
					__( 'Featured Image → Client Avatar Photo', 'gradientthemes-frontpage-elements' ),
				),
				'shortcode'   => '[gradientthemes_frontpage_elements_testimonials count="3" columns="3"]',
				'params'      => __( 'Parameters: count (number of testimonials, default 3), columns (1 to 4 desktop columns, default 3).', 'gradientthemes-frontpage-elements' ),
				'add_url'     => admin_url( 'post-new.php?post_type=gtfe_testimonial' ),
				'add_label'   => __( 'Add Testimonial', 'gradientthemes-frontpage-elements' ),
				'list_url'    => admin_url( 'edit.php?post_type=gtfe_testimonial' ),
				'list_label'  => __( 'Manage Testimonials', 'gradientthemes-frontpage-elements' ),
			),
			array(
				'title'       => __( 'FAQ Section', 'gradientthemes-frontpage-elements' ),
				'icon'        => 'dashicons-editor-help',
				'post_type'   => 'gtfe_faq',
				'description' => __( 'Renders frequently asked questions in an accessible collapsible accordion.', 'gradientthemes-frontpage-elements' ),
				'mapping'     => array(
					__( 'Post Title → Question', 'gradientthemes-frontpage-elements' ),
					__( 'Editor Content → Answer', 'gradientthemes-frontpage-elements' ),
					__( 'Order (Post Attributes) → Custom Display Order', 'gradientthemes-frontpage-elements' ),
				),
				'shortcode'   => '[gradientthemes_frontpage_elements_faq count="6"]',
				'params'      => __( 'Parameters: count (number of FAQ items to display, default 6).', 'gradientthemes-frontpage-elements' ),
				'add_url'     => admin_url( 'post-new.php?post_type=gtfe_faq' ),
				'add_label'   => __( 'Add New FAQ', 'gradientthemes-frontpage-elements' ),
				'list_url'    => admin_url( 'edit.php?post_type=gtfe_faq' ),
				'list_label'  => __( 'Manage FAQs', 'gradientthemes-frontpage-elements' ),
			),
		);
		?>
		<div class="wrap gtfe-admin-wrap">
			<div class="gtfe-admin-hero">
				<h1><?php echo esc_html__( 'FrontPage Elements — Shortcodes & Content Guide', 'gradientthemes-frontpage-elements' ); ?></h1>
				<p>
					<?php
					echo esc_html__(
						'FrontPage Elements lets you build modular front-page sections using standard WordPress editor fields (Title, Content, Featured Image, Excerpt, and Order) without bloated custom meta boxes. Add your content using the links below, then paste the corresponding shortcode into any page, post, or Shortcode block.',
						'gradientthemes-frontpage-elements'
					);
					?>
				</p>
			</div>

			<div class="gtfe-admin-grid">
				<?php foreach ( $sections as $section ) : ?>
					<?php $published_count = self::get_published_count( $section['post_type'] ); ?>
					<div class="gtfe-admin-card">
						<div>
							<div class="gtfe-admin-card-header">
								<h2 class="gtfe-admin-card-title">
									<span class="dashicons <?php echo esc_attr( $section['icon'] ); ?>" aria-hidden="true"></span>
									<?php echo esc_html( $section['title'] ); ?>
								</h2>
								<span class="gtfe-admin-badge">
									<?php
									printf(
										/* translators: %d: number of published items */
										esc_html__( '%d Published', 'gradientthemes-frontpage-elements' ),
										absint( $published_count )
									);
									?>
								</span>
							</div>

							<p class="gtfe-admin-desc"><?php echo esc_html( $section['description'] ); ?></p>

							<div class="gtfe-admin-mapping">
								<strong><?php echo esc_html__( 'Native WordPress Field Mapping:', 'gradientthemes-frontpage-elements' ); ?></strong>
								<ul>
									<?php foreach ( $section['mapping'] as $map_item ) : ?>
										<li><?php echo esc_html( $map_item ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>

							<div class="gtfe-admin-shortcode-box">
								<label><?php echo esc_html__( 'Copy-Ready Shortcode', 'gradientthemes-frontpage-elements' ); ?></label>
								<code class="gtfe-admin-code"><?php echo esc_html( $section['shortcode'] ); ?></code>
								<p class="gtfe-admin-params"><?php echo esc_html( $section['params'] ); ?></p>
							</div>
						</div>

						<div class="gtfe-admin-actions">
							<a class="button button-primary" href="<?php echo esc_url( $section['add_url'] ); ?>">
								<?php echo esc_html( $section['add_label'] ); ?>
							</a>
							<a class="button button-secondary" href="<?php echo esc_url( $section['list_url'] ); ?>">
								<?php echo esc_html( $section['list_label'] ); ?>
							</a>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
