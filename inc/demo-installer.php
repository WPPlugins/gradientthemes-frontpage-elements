<?php
/**
 * Gradient Front Page Elements - Built-in Demo Installer.
 *
 * Dynamically discovers ONLY existing demo subdirectories inside the plugin's
 * `/demos/` directory (never registers or bundles external/extra demos) and
 * provides an Appearance ▸ Demo Import screen with multi-step AJAX import
 * supporting both JSON (`content.json`, `options.json`, `widgets.json`) and
 * standard WordPress (`content.xml`, `customizer.dat`, `widgets.wie`) formats.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check WooCommerce installation and activation status.
 *
 * @return string 'active' | 'inactive' | 'not_installed'
 */
function gradientthemes_fpe_get_woocommerce_status() {
	if ( class_exists( 'WooCommerce' ) ) {
		return 'active';
	}
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
		return 'active';
	}
	if ( file_exists( WP_PLUGIN_DIR . '/woocommerce/woocommerce.php' ) ) {
		return 'inactive';
	}
	return 'not_installed';
}

/**
 * Return the admin URL of the built-in Demo Import page.
 *
 * @return string
 */
function gradientthemes_fpe_get_demo_page_url() {
	return admin_url( 'themes.php?page=gradientthemes-fpe-demos' );
}

/**
 * Format a folder slug (e.g. "horizon-botanical") into a readable title.
 *
 * @param string $slug Directory slug.
 * @return string
 */
function gradientthemes_fpe_format_demo_title( $slug ) {
	$title = str_replace( array( '-', '_' ), ' ', $slug );
	return ucwords( trim( $title ) );
}

/**
 * Check whether Pro features are currently active on the site.
 *
 * @return bool
 */
function gradientthemes_fpe_demo_is_pro_active() {
	return true;
}

/**
 * Determine whether a demo requires Pro based on its metadata (`demo.json` / `manifest.json`).
 *
 * Supports `"pro": true`, `"is_pro": true`, `"pro_only": true`, or `"tier": "pro"`.
 *
 * @param array  $meta Decoded demo metadata.
 * @param string $slug Demo directory slug.
 * @return bool
 */
function gradientthemes_fpe_demo_is_pro_only( $meta, $slug = '' ) {
	$is_pro_only = (
		! empty( $meta['pro'] ) ||
		! empty( $meta['is_pro'] ) ||
		! empty( $meta['pro_only'] ) ||
		( ! empty( $meta['tier'] ) && 'pro' === strtolower( (string) $meta['tier'] ) )
	);

	return (bool) apply_filters( 'gradientthemes_fpe_demo_is_pro_only', $is_pro_only, $slug, $meta );
}

/**
 * Detect a demo's live preview URL from demo metadata or its import files.
 *
 * Checks `demo.json` / `manifest.json` first (`demo_url`, `preview_url`,
 * `site_url`, `url`), then falls back to extracting the source site URL from
 * the demo's content import file (`content.json` or `content.xml`).
 *
 * @param array $meta  Decoded demo.json / manifest.json metadata.
 * @param array $files Detected demo file paths (`content`, `options`, `widgets`).
 * @return string Validated demo URL or empty string.
 */
/**
 * Initialize and return the global WP_Filesystem instance.
 *
 * @return WP_Filesystem_Base|false
 */
function gradientthemes_fpe_get_filesystem() {
	global $wp_filesystem;

	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}

	if ( ! $wp_filesystem ) {
		WP_Filesystem();
	}

	return ( $wp_filesystem instanceof WP_Filesystem_Base ) ? $wp_filesystem : false;
}

/**
 * Read a local file using WP_Filesystem.
 *
 * @param string $file_path Absolute path to file.
 * @param int    $max_bytes Optional byte cap (0 = full file).
 * @return string
 */
function gradientthemes_fpe_read_local_file( $file_path, $max_bytes = 0 ) {
	if ( '' === $file_path || ! file_exists( $file_path ) ) {
		return '';
	}
	$fs = gradientthemes_fpe_get_filesystem();
	if ( ! $fs ) {
		return '';
	}
	$contents = $fs->get_contents( $file_path );
	if ( ! is_string( $contents ) ) {
		return '';
	}
	if ( $max_bytes > 0 && strlen( $contents ) > $max_bytes ) {
		return substr( $contents, 0, $max_bytes );
	}
	return $contents;
}

function gradientthemes_fpe_detect_demo_url( $meta, $files ) {
	foreach ( array( 'demo_url', 'preview_url', 'site_url', 'url' ) as $key ) {
		if ( ! empty( $meta[ $key ] ) && is_string( $meta[ $key ] ) ) {
			$url = esc_url_raw( trim( $meta[ $key ] ) );
			if ( '' !== $url ) {
				return trailingslashit( $url );
			}
		}
	}

	$content_file = isset( $files['content'] ) ? $files['content'] : '';
	if ( '' === $content_file || ! file_exists( $content_file ) ) {
		return '';
	}

	// Read up to 64 KB from the start of the content file for fast URL detection.
	$chunk = gradientthemes_fpe_read_local_file( $content_file, 65536 );
	if ( ! is_string( $chunk ) || '' === $chunk ) {
		return '';
	}

	$ext = strtolower( pathinfo( $content_file, PATHINFO_EXTENSION ) );

	// 1. WXR XML: prefer <wp:base_blog_url>, <wp:base_site_url>, or channel <link>.
	if ( 'xml' === $ext ) {
		$xml_patterns = array(
			'/<wp:base_blog_url>(?:<!\[CDATA\[)?(https?:\/\/[^<\]]+)(?:\]\]>)?<\/wp:base_blog_url>/i',
			'/<wp:base_site_url>(?:<!\[CDATA\[)?(https?:\/\/[^<\]]+)(?:\]\]>)?<\/wp:base_site_url>/i',
			'/<channel>[\s\S]*?<link>(?:<!\[CDATA\[)?(https?:\/\/[^<\]]+)(?:\]\]>)?<\/link>/i',
		);
		foreach ( $xml_patterns as $pattern ) {
			if ( preg_match( $pattern, $chunk, $m ) && ! empty( $m[1] ) ) {
				$url = esc_url_raw( trim( $m[1] ) );
				if ( '' !== $url ) {
					return trailingslashit( $url );
				}
			}
		}
	}

	// 2. JSON or XML fallback: extract base site URL preceding `/wp-content/`.
	if ( preg_match( '/(https?:(?:\\\\\/|\/){2}[^\s"\'<>\\\\]+?)(?=(?:\\\\\/|\/)wp-content(?:\\\\\/|\/))/i', $chunk, $m ) && ! empty( $m[1] ) ) {
		$candidate = str_replace( '\/', '/', $m[1] );
		$url       = esc_url_raw( trim( $candidate ) );
		if ( '' !== $url ) {
			return trailingslashit( $url );
		}
	}

	return '';
}

/**
 * Scan ONLY the existing subdirectories inside `/demos/` and return their definitions.
 * Never adds hardcoded or external demos.
 *
 * @return array<string, array>
 */
function gradientthemes_fpe_get_existing_demos() {
	$demos_dir = GRADIENTTHEMES_FPE_DIR . 'demos/';
	$demos_uri = GRADIENTTHEMES_FPE_URI . 'demos/';

	if ( ! is_dir( $demos_dir ) ) {
		return array();
	}

	$entries = scandir( $demos_dir );
	if ( ! is_array( $entries ) ) {
		return array();
	}

	$demos = array();
	foreach ( $entries as $entry ) {
		if ( '.' === $entry || '..' === $entry || '.' === $entry[0] ) {
			continue;
		}
		$path = $demos_dir . $entry;
		if ( ! is_dir( $path ) ) {
			continue;
		}

		$slug     = sanitize_file_name( $entry );
		$dir      = trailingslashit( $path );
		$url_base = trailingslashit( $demos_uri . rawurlencode( $entry ) );

		// Optional metadata file (`demo.json` or `manifest.json`).
		$meta = array();
		foreach ( array( 'demo.json', 'manifest.json' ) as $meta_file ) {
			if ( file_exists( $dir . $meta_file ) ) {
				$raw_meta = gradientthemes_fpe_read_local_file( $dir . $meta_file );
				$decoded  = json_decode( $raw_meta, true );
				if ( is_array( $decoded ) ) {
					$meta = $decoded;
					break;
				}
			}
		}

		// Use remote screenshot URL from demo.json if provided, otherwise check local screenshot file.
		$screenshot = ! empty( $meta['screenshot_url'] ) ? esc_url_raw( $meta['screenshot_url'] ) : '';
		if ( '' === $screenshot ) {
			foreach ( array( 'screenshot.png', 'screenshot.jpg', 'screenshot.jpeg', 'screenshot.webp' ) as $img_file ) {
				if ( file_exists( $dir . $img_file ) ) {
					$screenshot = $url_base . $img_file;
					break;
				}
			}
		}

		// Auto-detect importable demo data files.
		$files = array(
			'content' => '',
			'options' => '',
			'widgets' => '',
		);
		foreach ( array( 'content.xml', 'content.json' ) as $f ) {
			if ( file_exists( $dir . $f ) ) {
				$files['content'] = $dir . $f;
				break;
			}
		}
		foreach ( array( 'options.json', 'customizer.dat' ) as $f ) {
			if ( file_exists( $dir . $f ) ) {
				$files['options'] = $dir . $f;
				break;
			}
		}
		foreach ( array( 'widgets.json', 'widgets.wie' ) as $f ) {
			if ( file_exists( $dir . $f ) ) {
				$files['widgets'] = $dir . $f;
				break;
			}
		}

		$has_files = ( '' !== $files['content'] || '' !== $files['options'] || '' !== $files['widgets'] );

		$demos[ $slug ] = array(
			'slug'        => $slug,
			'dir'         => $dir,
			'title'       => ! empty( $meta['title'] ) ? sanitize_text_field( $meta['title'] ) : gradientthemes_fpe_format_demo_title( $slug ),
			'description' => ! empty( $meta['description'] ) ? sanitize_text_field( $meta['description'] ) : '',
			'demo_url'    => gradientthemes_fpe_detect_demo_url( $meta, $files ),
			'is_pro'      => gradientthemes_fpe_demo_is_pro_only( $meta, $slug ),
			'front_page'  => ! empty( $meta['front_page'] ) ? sanitize_text_field( $meta['front_page'] ) : '',
			'blog_page'   => ! empty( $meta['blog_page'] ) ? sanitize_text_field( $meta['blog_page'] ) : '',
			'screenshot'  => $screenshot,
			'files'       => $files,
			'has_files'   => $has_files,
		);
	}

	ksort( $demos );

	return $demos;
}

/**
 * Register the Appearance ▸ Demo Import admin submenu page.
 */
function gradientthemes_fpe_register_demo_page() {
	add_theme_page(
		__( 'Demo Import', 'gradientthemes-frontpage-elements' ),
		__( 'Demo Import', 'gradientthemes-frontpage-elements' ),
		'import',
		'gradientthemes-fpe-demos',
		'gradientthemes_fpe_render_demo_page'
	);
}
add_action( 'admin_menu', 'gradientthemes_fpe_register_demo_page' );

/**
 * Enqueue Demo Installer assets only on the Demo Import page.
 *
 * @param string $hook_suffix Current admin screen hook suffix.
 */
function gradientthemes_fpe_demo_installer_assets( $hook_suffix ) {
	if ( 'appearance_page_gradientthemes-fpe-demos' !== $hook_suffix ) {
		return;
	}

	$css = GRADIENTTHEMES_FPE_DIR . 'assets/css/admin-demo-installer.css';
	$js  = GRADIENTTHEMES_FPE_DIR . 'assets/js/admin-demo-installer.js';

	wp_enqueue_style(
		'gradientthemes-fpe-demo-installer',
		GRADIENTTHEMES_FPE_URI . 'assets/css/admin-demo-installer.css',
		array(),
		file_exists( $css ) ? filemtime( $css ) : GRADIENTTHEMES_FPE_VERSION
	);

	wp_enqueue_script(
		'gradientthemes-fpe-demo-installer',
		GRADIENTTHEMES_FPE_URI . 'assets/js/admin-demo-installer.js',
		array( 'jquery' ),
		file_exists( $js ) ? filemtime( $js ) : GRADIENTTHEMES_FPE_VERSION,
		true
	);

	wp_localize_script(
		'gradientthemes-fpe-demo-installer',
		'gtFpeDemoInstaller',
		array(
			'ajaxUrl'   => esc_url( admin_url( 'admin-ajax.php' ) ),
			'nonce'     => wp_create_nonce( 'gradientthemes_fpe_demo_import' ),
			'siteUrl'   => esc_url( home_url( '/' ) ),
			'wooStatus' => gradientthemes_fpe_get_woocommerce_status(),
			'i18n'      => array(
				'confirmTitle'     => __( 'Import Demo', 'gradientthemes-frontpage-elements' ),
				'startImport'      => __( 'Start Import', 'gradientthemes-frontpage-elements' ),
				'cancel'           => __( 'Cancel', 'gradientthemes-frontpage-elements' ),
				'stepWooInstall'   => __( 'Installing & activating WooCommerce…', 'gradientthemes-frontpage-elements' ),
				'stepWooActivate'  => __( 'Activating WooCommerce…', 'gradientthemes-frontpage-elements' ),
				'stepContent'      => __( 'Importing demo content & media…', 'gradientthemes-frontpage-elements' ),
				'stepOptions'      => __( 'Importing Customizer & theme settings…', 'gradientthemes-frontpage-elements' ),
				'stepWidgets'      => __( 'Importing widgets…', 'gradientthemes-frontpage-elements' ),
				'stepFinalize'     => __( 'Finalizing menus, homepage & permalinks…', 'gradientthemes-frontpage-elements' ),
				'completeTitle'    => __( 'Demo import completed!', 'gradientthemes-frontpage-elements' ),
				'viewSite'         => __( 'View Site', 'gradientthemes-frontpage-elements' ),
				'close'            => __( 'Close', 'gradientthemes-frontpage-elements' ),
				'importing'        => __( 'Importing…', 'gradientthemes-frontpage-elements' ),
				'installingWoo'    => __( 'Installing & Activating WooCommerce…', 'gradientthemes-frontpage-elements' ),
				'activatingWoo'    => __( 'Activating WooCommerce…', 'gradientthemes-frontpage-elements' ),
				'wooReady'         => __( 'WooCommerce activated! Reloading…', 'gradientthemes-frontpage-elements' ),
				'selectAtLeastOne' => __( 'Please select at least one item to import.', 'gradientthemes-frontpage-elements' ),
				'uploadingZip'     => __( 'Uploading & reading ZIP…', 'gradientthemes-frontpage-elements' ),
				'uploadZipBtn'     => __( 'Upload & Import ZIP', 'gradientthemes-frontpage-elements' ),
				'selectZipFirst'   => __( 'Please choose a .zip demo file first.', 'gradientthemes-frontpage-elements' ),
				'invalidZipType'   => __( 'Only .zip files are supported.', 'gradientthemes-frontpage-elements' ),
				'genericError'     => __( 'An unexpected error occurred during import. Please try again.', 'gradientthemes-frontpage-elements' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'gradientthemes_fpe_demo_installer_assets' );

/**
 * Render the Appearance ▸ Demo Import page showing only existing demos in `/demos/`.
 */
function gradientthemes_fpe_render_demo_page() {
	if ( ! current_user_can( 'import' ) ) {
		wp_die( esc_html__( 'You do not have permission to import demos.', 'gradientthemes-frontpage-elements' ) );
	}

	$demos         = gradientthemes_fpe_get_existing_demos();
	$theme         = wp_get_theme();
	$woo_status    = gradientthemes_fpe_get_woocommerce_status();
	$woo_active    = ( 'active' === $woo_status );
	$is_pro_active = gradientthemes_fpe_demo_is_pro_active();
	$pro_url       = $theme->get( 'ThemeURI' );
	if ( empty( $pro_url ) ) {
		$pro_url = $theme->get( 'AuthorURI' );
	}
	$pro_url = apply_filters( 'gradientthemes_fpe_demo_pro_url', $pro_url, $theme );
	?>
	<div class="wrap gt-demo-wrap">
		<div class="gt-demo-header">
			<div>
				<h1><?php esc_html_e( 'Starter Demo Importer', 'gradientthemes-frontpage-elements' ); ?></h1>
				<p class="gt-demo-subtitle">
					<?php
					printf(
						/* translators: %s: active theme name */
						esc_html__( 'Available demos for %s. Select a demo below to import its content, Customizer settings, and widgets.', 'gradientthemes-frontpage-elements' ),
						'<strong>' . esc_html( $theme->get( 'Name' ) ) . '</strong>'
					);
					?>
				</p>
			</div>
			<div class="gt-demo-header__actions">
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=gradientthemes_fpe_export_demo_zip' ), 'gradientthemes_fpe_export_demo_zip' ) ); ?>" class="button button-secondary gt-demo-export-btn">
					<span class="dashicons dashicons-download" aria-hidden="true"></span>
					<?php esc_html_e( 'Export Current Site (.zip)', 'gradientthemes-frontpage-elements' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[panel]=tb_home_sections' ) ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Customize Home Sections', 'gradientthemes-frontpage-elements' ); ?>
				</a>
			</div>
		</div>

		<?php if ( ! $woo_active ) : ?>
			<div class="notice notice-info inline gt-demo-woo-notice">
				<div class="gt-demo-woo-notice__row">
					<div>
						<p class="gt-demo-woo-notice__title">
							<strong><?php esc_html_e( 'WooCommerce Will Be Installed & Activated Automatically', 'gradientthemes-frontpage-elements' ); ?></strong>
						</p>
						<p class="gt-demo-woo-notice__desc">
							<?php
							if ( 'inactive' === $woo_status ) {
								esc_html_e( 'WooCommerce is installed but inactive. It will be activated automatically when you start a demo import.', 'gradientthemes-frontpage-elements' );
							} else {
								esc_html_e( 'These store demos require WooCommerce. It will be installed and activated automatically when you start a demo import.', 'gradientthemes-frontpage-elements' );
							}
							?>
						</p>
					</div>
				</div>
				<p class="gt-demo-woo-notice__feedback" role="status" aria-live="polite" hidden></p>
			</div>
		<?php endif; ?>

		<!-- Custom Demo ZIP Uploader -->
		<div class="gt-demo-upload-card">
			<div class="gt-demo-upload-card__info">
				<h2><?php esc_html_e( 'Import Custom Exported Demo (.zip)', 'gradientthemes-frontpage-elements' ); ?></h2>
				<p>
					<?php esc_html_e( 'Upload a .zip archive containing your exported demo files (content.json or content.xml, options.json or customizer.dat, and/or widgets.json or widgets.wie).', 'gradientthemes-frontpage-elements' ); ?>
				</p>
			</div>
			<form id="gt-demo-zip-form" class="gt-demo-upload-card__form" enctype="multipart/form-data">
				<label class="gt-demo-dropzone" for="gt-demo-zip-input">
					<span class="dashicons dashicons-upload" aria-hidden="true"></span>
					<span class="gt-demo-dropzone__text" data-default="<?php esc_attr_e( 'Choose a demo .zip file or drag & drop it here', 'gradientthemes-frontpage-elements' ); ?>">
						<?php esc_html_e( 'Choose a demo .zip file or drag & drop it here', 'gradientthemes-frontpage-elements' ); ?>
					</span>
					<input type="file" id="gt-demo-zip-input" name="demo_zip" accept=".zip,application/zip,application/x-zip-compressed" />
				</label>
				<button type="submit" class="button button-primary gt-js-upload-zip">
					<?php esc_html_e( 'Upload & Import ZIP', 'gradientthemes-frontpage-elements' ); ?>
				</button>
			</form>
			<p class="gt-demo-upload-card__feedback" role="status" aria-live="polite" hidden></p>
		</div>

		<?php if ( empty( $demos ) ) : ?>
			<div class="notice notice-info inline">
				<p><?php esc_html_e( 'No demo folders were found inside the plugin\'s demos directory.', 'gradientthemes-frontpage-elements' ); ?></p>
			</div>
		<?php else : ?>
			<div class="gt-demo-grid">
				<?php foreach ( $demos as $demo ) : ?>
					<article
						class="gt-demo-card<?php echo $demo['has_files'] ? '' : ' is-empty'; ?>"
						data-demo-slug="<?php echo esc_attr( $demo['slug'] ); ?>"
						data-demo-title="<?php echo esc_attr( $demo['title'] ); ?>"
						data-has-content="<?php echo '' !== $demo['files']['content'] ? '1' : '0'; ?>"
						data-has-options="<?php echo '' !== $demo['files']['options'] ? '1' : '0'; ?>"
						data-has-widgets="<?php echo '' !== $demo['files']['widgets'] ? '1' : '0'; ?>"
					>
						<div class="gt-demo-card__media">
							<?php if ( ! empty( $demo['is_pro'] ) ) : ?>
								<span class="gt-demo-pro-badge"><?php esc_html_e( 'Pro', 'gradientthemes-frontpage-elements' ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $demo['screenshot'] ) : ?>
								<img src="<?php echo esc_url( $demo['screenshot'] ); ?>" alt="<?php echo esc_attr( $demo['title'] ); ?>" loading="lazy" />
							<?php else : ?>
								<div class="gt-demo-card__placeholder">
									<span class="dashicons dashicons-layout" aria-hidden="true"></span>
									<span class="gt-demo-card__placeholder-title"><?php echo esc_html( $demo['title'] ); ?></span>
								</div>
							<?php endif; ?>
						</div>

						<div class="gt-demo-card__body">
							<div class="gt-demo-card__head">
								<h2><?php echo esc_html( $demo['title'] ); ?></h2>
								<code class="gt-demo-card__slug"><?php echo esc_html( $demo['slug'] ); ?></code>
							</div>

							<?php if ( '' !== $demo['description'] ) : ?>
								<p class="gt-demo-card__desc"><?php echo esc_html( $demo['description'] ); ?></p>
							<?php endif; ?>

							<div class="gt-demo-card__files">
								<?php if ( $demo['has_files'] ) : ?>
									<?php if ( '' !== $demo['files']['content'] ) : ?>
										<span class="gt-file-badge"><?php esc_html_e( 'Content', 'gradientthemes-frontpage-elements' ); ?></span>
									<?php endif; ?>
									<?php if ( '' !== $demo['files']['options'] ) : ?>
										<span class="gt-file-badge"><?php esc_html_e( 'Customizer Options', 'gradientthemes-frontpage-elements' ); ?></span>
									<?php endif; ?>
									<?php if ( '' !== $demo['files']['widgets'] ) : ?>
										<span class="gt-file-badge"><?php esc_html_e( 'Widgets', 'gradientthemes-frontpage-elements' ); ?></span>
									<?php endif; ?>
								<?php else : ?>
									<span class="gt-file-badge gt-file-badge--empty">
										<?php esc_html_e( 'Awaiting demo export files in demos/', 'gradientthemes-frontpage-elements' ); ?><?php echo esc_html( $demo['slug'] ); ?>/
									</span>
								<?php endif; ?>
							</div>

							<div class="gt-demo-card__actions">
								<?php if ( ! empty( $demo['is_pro'] ) && ! $is_pro_active ) : ?>
									<a href="<?php echo esc_url( $pro_url ? $pro_url : '#' ); ?>" class="button button-primary gt-demo-pro-btn" target="_blank" rel="noopener noreferrer">
										<svg class="gt-demo-pro-btn__icon" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 22 12 18.56 5.82 22 7 14.14l-5-4.87 6.91-1.01L12 2z"/></svg>
										<span><?php esc_html_e( 'Go Pro', 'gradientthemes-frontpage-elements' ); ?></span>
									</a>
								<?php elseif ( $demo['has_files'] ) : ?>
									<button type="button" class="button button-primary gt-js-open-import">
										<?php esc_html_e( 'Import Demo', 'gradientthemes-frontpage-elements' ); ?>
									</button>
								<?php else : ?>
									<button type="button" class="button button-secondary" disabled="disabled" title="<?php esc_attr_e( 'Add content.json/content.xml, options.json/customizer.dat, or widgets.json/widgets.wie to this demo folder.', 'gradientthemes-frontpage-elements' ); ?>">
										<?php esc_html_e( 'Import Demo', 'gradientthemes-frontpage-elements' ); ?>
									</button>
								<?php endif; ?>

								<?php if ( '' !== $demo['demo_url'] ) : ?>
									<a href="<?php echo esc_url( $demo['demo_url'] ); ?>" class="button button-secondary gt-demo-preview-btn" target="_blank" rel="noopener noreferrer">
										<svg class="gt-demo-preview-btn__icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
										<span><?php esc_html_e( 'Preview', 'gradientthemes-frontpage-elements' ); ?></span>
									</a>
								<?php endif; ?>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<!-- Import Confirmation & Progress Modal -->
		<div id="gt-demo-modal" class="gt-demo-modal" role="dialog" aria-modal="true" aria-labelledby="gt-demo-modal-title" hidden>
			<div class="gt-demo-modal__backdrop"></div>
			<div class="gt-demo-modal__dialog">
				<div class="gt-demo-modal__header">
					<h2 id="gt-demo-modal-title"><?php esc_html_e( 'Import Demo', 'gradientthemes-frontpage-elements' ); ?></h2>
					<button type="button" class="gt-demo-modal__close gt-js-close-modal" aria-label="<?php esc_attr_e( 'Close modal', 'gradientthemes-frontpage-elements' ); ?>">&times;</button>
				</div>

				<div class="gt-demo-modal__body">
					<div class="gt-demo-modal__options">
						<p class="gt-demo-modal__note">
							<?php esc_html_e( 'Choose which parts of this demo to import. Existing content will be preserved, while Customizer settings and widget areas may be updated. Demo media images are fetched on-demand from the demo server during import.', 'gradientthemes-frontpage-elements' ); ?>
						</p>
						<ul class="gt-demo-checklist">
							<li class="gt-opt-content">
								<label>
									<input type="checkbox" id="gt-imp-content" checked="checked" />
									<strong><?php esc_html_e( 'Import Content', 'gradientthemes-frontpage-elements' ); ?></strong>
									<span><?php esc_html_e( 'Pages, posts, products, menus, and media attachments.', 'gradientthemes-frontpage-elements' ); ?></span>
								</label>
							</li>
							<li class="gt-opt-options">
								<label>
									<input type="checkbox" id="gt-imp-options" checked="checked" />
									<strong><?php esc_html_e( 'Import Customizer & Theme Options', 'gradientthemes-frontpage-elements' ); ?></strong>
									<span><?php esc_html_e( 'Home Sections configuration, colors, layout, and homepage settings.', 'gradientthemes-frontpage-elements' ); ?></span>
								</label>
							</li>
							<li class="gt-opt-widgets">
								<label>
									<input type="checkbox" id="gt-imp-widgets" checked="checked" />
									<strong><?php esc_html_e( 'Import Widgets', 'gradientthemes-frontpage-elements' ); ?></strong>
									<span><?php esc_html_e( 'Sidebar and footer widget areas.', 'gradientthemes-frontpage-elements' ); ?></span>
								</label>
							</li>
						</ul>
					</div>

					<div class="gt-demo-modal__progress" hidden>
						<div class="gt-demo-modal__complete" role="status" aria-live="polite" hidden>
							<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
							<span class="gt-demo-modal__complete-text"><?php esc_html_e( 'Demo import completed!', 'gradientthemes-frontpage-elements' ); ?></span>
						</div>
						<div class="gt-progress-bar">
							<div class="gt-progress-bar__fill" style="width: 0%;"></div>
						</div>
						<ul class="gt-progress-log"></ul>
					</div>

					<p class="gt-demo-modal__error" role="alert" hidden></p>
				</div>

				<div class="gt-demo-modal__footer">
					<button type="button" class="button button-secondary gt-js-close-modal"><?php esc_html_e( 'Cancel', 'gradientthemes-frontpage-elements' ); ?></button>
					<button type="button" class="button button-primary gt-js-start-import"><?php esc_html_e( 'Start Import', 'gradientthemes-frontpage-elements' ); ?></button>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="button button-primary gt-js-view-site" target="_blank" rel="noopener noreferrer" hidden><?php esc_html_e( 'View Site', 'gradientthemes-frontpage-elements' ); ?></a>
				</div>
			</div>
		</div>
	</div>
	<?php
}

/* ==========================================================================
   Import Helpers & AJAX Endpoint
   ========================================================================== */

/**
 * Retrieve the transient key used to map old IDs -> new IDs during an import session.
 *
 * @param string $slug Demo slug.
 * @return string
 */
function gradientthemes_fpe_import_map_key( $slug ) {
	return 'gt_fpe_imp_' . md5( get_current_user_id() . '_' . $slug );
}

/**
 * Find an existing post strictly matching both slug and post_type.
 * Unlike WordPress's get_page_by_path(), this never collides with Media Library
 * attachment posts that share the same filename/slug as a product or page.
 *
 * @param string $post_name Sanitized post slug.
 * @param string $post_type Post type slug.
 * @return WP_Post|null
 */
function gradientthemes_fpe_find_existing_post( $post_name, $post_type ) {
	$post_name = sanitize_title( (string) $post_name );
	$post_type = sanitize_key( (string) $post_type );
	if ( '' === $post_name || '' === $post_type ) {
		return null;
	}
	$matches = get_posts(
		array(
			'name'                   => $post_name,
			'post_type'              => $post_type,
			'post_status'            => array( 'publish', 'private', 'draft', 'pending', 'future' ),
			'posts_per_page'         => 1,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	if ( ! empty( $matches[0] ) && $matches[0] instanceof WP_Post && $matches[0]->post_type === $post_type ) {
		return $matches[0];
	}
	return null;
}

/**
 * Remap comma-separated attachment IDs (e.g. WooCommerce `_product_image_gallery`).
 *
 * @param mixed $raw_value Original gallery meta value.
 * @param array $post_map  Old-to-new post/attachment ID map.
 * @return string
 */
function gradientthemes_fpe_remap_gallery_ids( $raw_value, $post_map ) {
	if ( ! is_string( $raw_value ) && ! is_numeric( $raw_value ) ) {
		return '';
	}
	$parts  = array_filter( array_map( 'absint', explode( ',', (string) $raw_value ) ) );
	$mapped = array();
	foreach ( $parts as $old_id ) {
		if ( isset( $post_map[ $old_id ] ) ) {
			$mapped[] = (int) $post_map[ $old_id ];
		}
	}
	return implode( ',', array_values( array_unique( $mapped ) ) );
}

/**
 * Locate a local image file matching a relative path or URL inside the demo directory
 * (or local WordPress uploads directory when importing a localhost export).
 *
 * @param string $url_or_path Raw attachment URL or relative file path.
 * @param string $demo_dir    Absolute path to the demo folder (with trailing slash).
 * @return string Absolute local file path or empty string.
 */
function gradientthemes_fpe_find_local_demo_file( $url_or_path, $demo_dir = '' ) {
	$url_or_path = trim( (string) $url_or_path );
	if ( '' === $url_or_path ) {
		return '';
	}

	$demo_dir = '' !== $demo_dir ? trailingslashit( wp_normalize_path( $demo_dir ) ) : '';
	$is_http  = ( 0 === stripos( $url_or_path, 'http://' ) || 0 === stripos( $url_or_path, 'https://' ) );
	$url_path = $is_http ? (string) wp_parse_url( $url_or_path, PHP_URL_PATH ) : $url_or_path;
	$filename = sanitize_file_name( wp_basename( $url_path ) );

	// 1. Check bundled files inside the demo folder / extracted ZIP.
	if ( '' !== $demo_dir && is_dir( $demo_dir ) ) {
		$candidates = array();
		if ( ! $is_http ) {
			$clean_rel = ltrim( str_replace( array( '../', '..\\' ), '', wp_normalize_path( $url_or_path ) ), '/' );
			if ( '' !== $clean_rel ) {
				$candidates[] = $demo_dir . $clean_rel;
			}
		}
		if ( '' !== $filename ) {
			$candidates[] = $demo_dir . $filename;
			$candidates[] = $demo_dir . 'images/' . $filename;
			$candidates[] = $demo_dir . 'media/' . $filename;
			$candidates[] = $demo_dir . 'uploads/' . $filename;
			$candidates[] = $demo_dir . 'assets/images/' . $filename;
		}
		foreach ( $candidates as $candidate ) {
			if ( is_file( $candidate ) && is_readable( $candidate ) ) {
				return $candidate;
			}
		}
	}

	// 2. If the URL points to a local wp-content/uploads path on this same server, read it directly.
	if ( $is_http && false !== strpos( $url_path, '/wp-content/uploads/' ) ) {
		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['basedir'] ) ) {
			$rel_pos = strpos( $url_path, '/wp-content/uploads/' );
			$rel     = ltrim( substr( $url_path, $rel_pos + strlen( '/wp-content/uploads/' ) ), '/' );
			$rel     = str_replace( array( '../', '..\\' ), '', wp_normalize_path( $rel ) );
			$local   = trailingslashit( wp_normalize_path( $uploads['basedir'] ) ) . $rel;
			if ( is_file( $local ) && is_readable( $local ) ) {
				return $local;
			}
		}
	}

	return '';
}

/**
 * Sideload a local demo image file or remote/localhost URL into the Media Library safely.
 *
 * @param string $url      Image URL or relative path inside the demo folder.
 * @param int    $post_id  Optional parent post ID.
 * @param string $title    Optional attachment title.
 * @param string $demo_dir Optional demo folder path for bundled local images.
 * @return int Attachment ID or 0 on failure.
 */
function gradientthemes_fpe_sideload_attachment( $url, $post_id = 0, $title = '', $demo_dir = '' ) {
	$raw = trim( (string) $url );
	if ( '' === $raw ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$is_http  = ( 0 === stripos( $raw, 'http://' ) || 0 === stripos( $raw, 'https://' ) );
	$url_path = $is_http ? (string) wp_parse_url( $raw, PHP_URL_PATH ) : $raw;
	$filename = sanitize_file_name( wp_basename( $url_path ) );

	// Reuse existing attachment if the same filename was already imported.
	if ( '' !== $filename ) {
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_wp_attached_file',
						'value'   => $filename,
						'compare' => 'LIKE',
					),
				),
			)
		);
		if ( ! empty( $existing[0] ) ) {
			return (int) $existing[0];
		}
	}

	$tmp = '';

	// 1. Prefer a local file inside an uploaded demo ZIP or local uploads.
	$local_file = gradientthemes_fpe_find_local_demo_file( $raw, $demo_dir );
	if ( '' !== $local_file ) {
		$tmp = wp_tempnam( $filename ? $filename : 'demo-media.jpg' );
		$fs  = gradientthemes_fpe_get_filesystem();
		if ( ! $tmp || ! $fs || ! $fs->copy( $local_file, $tmp, true ) ) {
			if ( $tmp && file_exists( $tmp ) ) {
				wp_delete_file( $tmp );
			}
			$tmp = '';
		}
	}

	// 2. Otherwise download on-demand via HTTPS using WordPress's standard download_url().
	if ( '' === $tmp && $is_http ) {
		$clean_url = esc_url_raw( $raw );
		if ( '' !== $clean_url ) {
			$downloaded = download_url( $clean_url, 25 );
			if ( ! is_wp_error( $downloaded ) && is_string( $downloaded ) ) {
				$tmp = $downloaded;
			}
		}
	}

	if ( '' === $tmp || ! file_exists( $tmp ) ) {
		return 0;
	}

	$file_array = array(
		'name'     => '' !== $filename ? $filename : 'demo-media.jpg',
		'tmp_name' => $tmp,
	);

	$att_id = media_handle_sideload( $file_array, $post_id, sanitize_text_field( $title ) );
	if ( is_wp_error( $att_id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}

	return (int) $att_id;
}

/**
 * Import content from an Advanced-Import-compatible `content.json` file.
 *
 * @param string $file_path Path to content.json.
 * @param array  $map       Reference to ID map array (`posts`, `terms`, `menus`).
 * @return array{imported:int,message:string}
 */
function gradientthemes_fpe_import_content_json( $file_path, &$map ) {
	$raw  = gradientthemes_fpe_read_local_file( $file_path );
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		return array(
			'imported' => 0,
			'message'  => __( 'Invalid content.json format.', 'gradientthemes-frontpage-elements' ),
		);
	}

	$imported       = 0;
	$media_imported = 0;
	$demo_dir       = trailingslashit( dirname( $file_path ) );

	if ( function_exists( 'wp_raise_memory_limit' ) ) {
		wp_raise_memory_limit( 'admin' );
	}
	wp_defer_term_counting( true );
	wp_defer_comment_counting( true );

	// 1. Attachments first so `_thumbnail_id`, `_product_image_gallery`, and term `thumbnail_id` can be remapped.
	if ( ! empty( $data['attachment'] ) && is_array( $data['attachment'] ) ) {
		foreach ( $data['attachment'] as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$old_id = isset( $item['post_id'] ) ? absint( $item['post_id'] ) : 0;
			$title  = isset( $item['post_title'] ) ? $item['post_title'] : '';
			$new_id = 0;
			foreach ( array( 'file', 'url', 'guid' ) as $src_key ) {
				if ( empty( $item[ $src_key ] ) ) {
					continue;
				}
				$new_id = gradientthemes_fpe_sideload_attachment( (string) $item[ $src_key ], 0, $title, $demo_dir );
				if ( $new_id > 0 ) {
					break;
				}
			}
			if ( $new_id > 0 ) {
				if ( $old_id > 0 ) {
					$map['posts'][ $old_id ] = $new_id;
				}
				++$imported;
				++$media_imported;
			}
		}
	}

	// 2. Non-attachment, non-nav-menu-item post types (pages, posts, products, etc.).
	$deferred_nav = array();
	foreach ( $data as $post_type => $items ) {
		if ( 'attachment' === $post_type || ! is_array( $items ) ) {
			continue;
		}
		if ( 'nav_menu_item' === $post_type ) {
			$deferred_nav = $items;
			continue;
		}
		if ( ! post_type_exists( $post_type ) ) {
			continue;
		}

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$old_id    = isset( $item['post_id'] ) ? absint( $item['post_id'] ) : 0;
			$post_name = isset( $item['post_name'] ) ? sanitize_title( $item['post_name'] ) : '';
			$title     = isset( $item['post_title'] ) ? wp_kses_post( $item['post_title'] ) : '';

			// Reuse existing slug + post_type if already present (strictly excluding attachments).
			$existing = gradientthemes_fpe_find_existing_post( $post_name, $post_type );
			if ( $existing instanceof WP_Post ) {
				if ( $old_id > 0 ) {
					$map['posts'][ $old_id ] = (int) $existing->ID;
				}
				if ( ! empty( $item['meta']['_wp_page_template'] ) ) {
					update_post_meta( (int) $existing->ID, '_wp_page_template', sanitize_text_field( $item['meta']['_wp_page_template'] ) );
				}
				if ( ! get_post_thumbnail_id( (int) $existing->ID ) && ! empty( $item['meta']['_thumbnail_id'] ) && isset( $map['posts'][ absint( $item['meta']['_thumbnail_id'] ) ] ) ) {
					update_post_meta( (int) $existing->ID, '_thumbnail_id', (int) $map['posts'][ absint( $item['meta']['_thumbnail_id'] ) ] );
				}
				if ( '' === (string) get_post_meta( (int) $existing->ID, '_product_image_gallery', true ) && ! empty( $item['meta']['_product_image_gallery'] ) ) {
					$gallery_ids = gradientthemes_fpe_remap_gallery_ids( $item['meta']['_product_image_gallery'], $map['posts'] );
					if ( '' !== $gallery_ids ) {
						update_post_meta( (int) $existing->ID, '_product_image_gallery', $gallery_ids );
					}
				}
				continue;
			}

			$postarr = array(
				'post_type'    => $post_type,
				'post_title'   => $title,
				'post_name'    => $post_name,
				'post_status'  => ! empty( $item['post_status'] ) ? sanitize_key( $item['post_status'] ) : 'publish',
				'post_content' => isset( $item['post_content'] ) ? $item['post_content'] : '',
				'post_excerpt' => isset( $item['post_excerpt'] ) ? $item['post_excerpt'] : '',
				'menu_order'   => isset( $item['menu_order'] ) ? absint( $item['menu_order'] ) : 0,
			);

			$new_id = wp_insert_post( wp_slash( $postarr ), true );
			if ( is_wp_error( $new_id ) || ! $new_id ) {
				continue;
			}

			if ( $old_id > 0 ) {
				$map['posts'][ $old_id ] = (int) $new_id;
			}
			++$imported;

			// Post meta (remap thumbnail & gallery IDs where mapped).
			if ( ! empty( $item['meta'] ) && is_array( $item['meta'] ) ) {
				foreach ( $item['meta'] as $meta_key => $meta_val ) {
					if ( in_array( $meta_key, array( '_edit_lock', '_edit_last' ), true ) ) {
						continue;
					}
					if ( '_thumbnail_id' === $meta_key && isset( $map['posts'][ absint( $meta_val ) ] ) ) {
						$meta_val = $map['posts'][ absint( $meta_val ) ];
					} elseif ( '_product_image_gallery' === $meta_key ) {
						$meta_val = gradientthemes_fpe_remap_gallery_ids( $meta_val, $map['posts'] );
					}
					update_post_meta( $new_id, sanitize_key( $meta_key ), $meta_val );
				}
			}

			// Terms.
			if ( ! empty( $item['terms'] ) && is_array( $item['terms'] ) ) {
				foreach ( $item['terms'] as $taxonomy => $term_list ) {
					if ( ! taxonomy_exists( $taxonomy ) || empty( $term_list ) || ! is_array( $term_list ) ) {
						continue;
					}
					$term_ids = array();
					foreach ( $term_list as $term_data ) {
						if ( ! is_array( $term_data ) || empty( $term_data['name'] ) ) {
							continue;
						}
						$term_slug = ! empty( $term_data['slug'] ) ? sanitize_title( $term_data['slug'] ) : sanitize_title( $term_data['name'] );
						$term_name = sanitize_text_field( html_entity_decode( (string) $term_data['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
						$exists    = term_exists( $term_slug, $taxonomy );
						if ( ! $exists ) {
							$exists = wp_insert_term( $term_name, $taxonomy, array( 'slug' => $term_slug ) );
						}
						if ( ! is_wp_error( $exists ) && ! empty( $exists['term_id'] ) ) {
							$tid        = (int) $exists['term_id'];
							$term_ids[] = $tid;
							if ( ! empty( $term_data['term_id'] ) ) {
								$map['terms'][ absint( $term_data['term_id'] ) ] = $tid;
							}
							if ( ! empty( $term_data['thumbnail_id'] ) && isset( $map['posts'][ absint( $term_data['thumbnail_id'] ) ] ) ) {
								update_term_meta( $tid, 'thumbnail_id', (int) $map['posts'][ absint( $term_data['thumbnail_id'] ) ] );
							}
						}
					}
					if ( ! empty( $term_ids ) ) {
						wp_set_object_terms( $new_id, $term_ids, $taxonomy );
					}
				}
			}
		}
	}

	// 2b. Standalone terms (e.g. product_cat thumbnails even for empty categories).
	if ( ! empty( $data['terms'] ) && is_array( $data['terms'] ) ) {
		foreach ( $data['terms'] as $taxonomy => $term_list ) {
			if ( ! taxonomy_exists( $taxonomy ) || empty( $term_list ) || ! is_array( $term_list ) ) {
				continue;
			}
			foreach ( $term_list as $term_data ) {
				if ( ! is_array( $term_data ) || empty( $term_data['name'] ) ) {
					continue;
				}
				$term_slug = ! empty( $term_data['slug'] ) ? sanitize_title( $term_data['slug'] ) : sanitize_title( $term_data['name'] );
				$term_name = sanitize_text_field( html_entity_decode( (string) $term_data['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				$exists    = term_exists( $term_slug, $taxonomy );
				if ( ! $exists ) {
					$exists = wp_insert_term( $term_name, $taxonomy, array( 'slug' => $term_slug ) );
				}
				if ( ! is_wp_error( $exists ) && ! empty( $exists['term_id'] ) ) {
					$tid = (int) $exists['term_id'];
					if ( ! empty( $term_data['term_id'] ) ) {
						$map['terms'][ absint( $term_data['term_id'] ) ] = $tid;
					}
					if ( ! empty( $term_data['thumbnail_id'] ) && isset( $map['posts'][ absint( $term_data['thumbnail_id'] ) ] ) ) {
						update_term_meta( $tid, 'thumbnail_id', (int) $map['posts'][ absint( $term_data['thumbnail_id'] ) ] );
					}
				}
			}
		}
	}

	// 3. Navigation menu items (after pages/posts exist so object IDs remap cleanly).
	if ( ! empty( $deferred_nav ) ) {
		foreach ( $deferred_nav as $item ) {
			if ( ! is_array( $item ) || empty( $item['terms']['nav_menu'][0] ) ) {
				continue;
			}
			$menu_info = $item['terms']['nav_menu'][0];
			$menu_name = ! empty( $menu_info['name'] ) ? sanitize_text_field( $menu_info['name'] ) : __( 'Demo Menu', 'gradientthemes-frontpage-elements' );
			$menu_obj  = wp_get_nav_menu_object( $menu_name );
			$menu_id   = $menu_obj ? (int) $menu_obj->term_id : (int) wp_create_nav_menu( $menu_name );
			if ( is_wp_error( $menu_id ) || ! $menu_id ) {
				continue;
			}
			if ( ! empty( $menu_info['term_id'] ) ) {
				$map['menus'][ absint( $menu_info['term_id'] ) ] = $menu_id;
			}

			$meta      = isset( $item['meta'] ) && is_array( $item['meta'] ) ? $item['meta'] : array();
			$item_type = ! empty( $meta['_menu_item_type'] ) ? sanitize_key( $meta['_menu_item_type'] ) : 'custom';
			$obj_type  = ! empty( $meta['_menu_item_object'] ) ? sanitize_key( $meta['_menu_item_object'] ) : 'custom';
			$obj_id    = ! empty( $meta['_menu_item_object_id'] ) ? absint( $meta['_menu_item_object_id'] ) : 0;

			if ( 'post_type' === $item_type && isset( $map['posts'][ $obj_id ] ) ) {
				$obj_id = $map['posts'][ $obj_id ];
			} elseif ( 'taxonomy' === $item_type && isset( $map['terms'][ $obj_id ] ) ) {
				$obj_id = $map['terms'][ $obj_id ];
			}

			$nav_args = array(
				'menu-item-title'     => isset( $item['post_title'] ) ? sanitize_text_field( $item['post_title'] ) : '',
				'menu-item-type'      => $item_type,
				'menu-item-object'    => $obj_type,
				'menu-item-object-id' => $obj_id,
				'menu-item-url'       => ! empty( $meta['_menu_item_url'] ) ? esc_url_raw( $meta['_menu_item_url'] ) : '',
				'menu-item-position'  => isset( $item['menu_order'] ) ? absint( $item['menu_order'] ) : 0,
				'menu-item-status'    => 'publish',
			);

			$nav_item_id = wp_update_nav_menu_item( $menu_id, 0, $nav_args );
			if ( ! is_wp_error( $nav_item_id ) && $nav_item_id ) {
				if ( ! empty( $item['post_id'] ) ) {
					$map['posts'][ absint( $item['post_id'] ) ] = (int) $nav_item_id;
				}
				++$imported;
			}
		}
	}

	wp_defer_term_counting( false );
	wp_defer_comment_counting( false );

	return array(
		'imported' => $imported,
		/* translators: 1: total imported items, 2: imported media attachments */
		'message'  => sprintf( __( 'Imported %1$d content items (%2$d images).', 'gradientthemes-frontpage-elements' ), $imported, $media_imported ),
	);
}

/**
 * Import content from a standard WordPress WXR `content.xml` file.
 *
 * @param string $file_path Path to content.xml.
 * @param array  $map       Reference to ID map array (`posts`, `terms`, `menus`).
 * @return array{imported:int,message:string}
 */
function gradientthemes_fpe_import_content_xml( $file_path, &$map ) {
	if ( ! function_exists( 'simplexml_load_file' ) ) {
		return array(
			'imported' => 0,
			'message'  => __( 'PHP SimpleXML extension is required to import XML content.', 'gradientthemes-frontpage-elements' ),
		);
	}

	libxml_use_internal_errors( true );
	$xml = simplexml_load_file( $file_path );
	if ( ! $xml || empty( $xml->channel ) ) {
		return array(
			'imported' => 0,
			'message'  => __( 'Could not parse content.xml file.', 'gradientthemes-frontpage-elements' ),
		);
	}

	$ns       = $xml->getNamespaces( true );
	$wp_ns    = isset( $ns['wp'] ) ? $ns['wp'] : 'http://wordpress.org/export/1.2/';
	$cnt_ns   = isset( $ns['content'] ) ? $ns['content'] : 'http://purl.org/rss/1.0/modules/content/';
	$exc_ns   = isset( $ns['excerpt'] ) ? $ns['excerpt'] : 'http://wordpress.org/export/1.2/excerpt/';
	$channel  = $xml->channel;
	$wp_chan  = $channel->children( $wp_ns );
	$imported = 0;

	// 1. Import terms & nav menus declared on the channel.
	foreach ( $wp_chan->term as $term ) {
		$tax     = sanitize_key( (string) $term->term_taxonomy );
		$slug    = sanitize_title( (string) $term->term_slug );
		$name    = sanitize_text_field( (string) $term->term_name );
		$old_tid = absint( (string) $term->term_id );

		if ( 'nav_menu' === $tax ) {
			$existing = wp_get_nav_menu_object( $name );
			$mid      = $existing ? (int) $existing->term_id : (int) wp_create_nav_menu( $name );
			if ( ! is_wp_error( $mid ) && $mid && $old_tid > 0 ) {
				$map['menus'][ $old_tid ] = $mid;
				$map['terms'][ $old_tid ] = $mid;
			}
			continue;
		}

		if ( ! taxonomy_exists( $tax ) || '' === $name ) {
			continue;
		}
		$exists = term_exists( $slug, $tax );
		if ( ! $exists ) {
			$exists = wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
		}
		if ( ! is_wp_error( $exists ) && ! empty( $exists['term_id'] ) && $old_tid > 0 ) {
			$map['terms'][ $old_tid ] = (int) $exists['term_id'];
		}
	}

	// 2. Partition items: attachments -> posts/pages/products -> nav_menu_items.
	$attachments = array();
	$posts       = array();
	$nav_items   = array();

	foreach ( $channel->item as $item ) {
		$wp_item = $item->children( $wp_ns );
		$ptype   = sanitize_key( (string) $wp_item->post_type );
		if ( 'attachment' === $ptype ) {
			$attachments[] = $item;
		} elseif ( 'nav_menu_item' === $ptype ) {
			$nav_items[] = $item;
		} else {
			$posts[] = $item;
		}
	}

	$demo_dir       = trailingslashit( dirname( $file_path ) );
	$media_imported = 0;

	if ( function_exists( 'wp_raise_memory_limit' ) ) {
		wp_raise_memory_limit( 'admin' );
	}
	wp_defer_term_counting( true );
	wp_defer_comment_counting( true );

	foreach ( $attachments as $item ) {
		$wp_item = $item->children( $wp_ns );
		$old_id  = absint( (string) $wp_item->post_id );
		$url     = (string) $wp_item->attachment_url;
		if ( '' === $url ) {
			$url = (string) $item->guid;
		}
		$new_id = gradientthemes_fpe_sideload_attachment( $url, 0, (string) $item->title, $demo_dir );
		if ( $new_id > 0 ) {
			if ( $old_id > 0 ) {
				$map['posts'][ $old_id ] = $new_id;
			}
			++$imported;
			++$media_imported;
		}
	}

	foreach ( $posts as $item ) {
		$wp_item  = $item->children( $wp_ns );
		$cnt_item = $item->children( $cnt_ns );
		$exc_item = $item->children( $exc_ns );
		$ptype    = sanitize_key( (string) $wp_item->post_type );
		if ( ! post_type_exists( $ptype ) ) {
			continue;
		}

		$old_id = absint( (string) $wp_item->post_id );
		$slug   = sanitize_title( (string) $wp_item->post_name );
		$exist  = gradientthemes_fpe_find_existing_post( $slug, $ptype );
		if ( $exist instanceof WP_Post ) {
			if ( $old_id > 0 ) {
				$map['posts'][ $old_id ] = (int) $exist->ID;
			}
			// Populate missing featured image or product gallery on existing content when re-importing.
			foreach ( $wp_item->postmeta as $pm ) {
				$mk = (string) $pm->meta_key;
				$mv = maybe_unserialize( (string) $pm->meta_value );
				if ( '_thumbnail_id' === $mk && ! get_post_thumbnail_id( (int) $exist->ID ) && isset( $map['posts'][ absint( $mv ) ] ) ) {
					update_post_meta( (int) $exist->ID, '_thumbnail_id', (int) $map['posts'][ absint( $mv ) ] );
				} elseif ( '_product_image_gallery' === $mk && '' === (string) get_post_meta( (int) $exist->ID, '_product_image_gallery', true ) ) {
					$gallery_ids = gradientthemes_fpe_remap_gallery_ids( $mv, $map['posts'] );
					if ( '' !== $gallery_ids ) {
						update_post_meta( (int) $exist->ID, '_product_image_gallery', $gallery_ids );
					}
				}
			}
			continue;
		}

		$new_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $ptype,
					'post_title'   => wp_kses_post( (string) $item->title ),
					'post_name'    => $slug,
					'post_status'  => sanitize_key( (string) $wp_item->status ) ?: 'publish',
					'post_content' => (string) $cnt_item->encoded,
					'post_excerpt' => (string) $exc_item->encoded,
					'menu_order'   => absint( (string) $wp_item->menu_order ),
				)
			),
			true
		);
		if ( is_wp_error( $new_id ) || ! $new_id ) {
			continue;
		}
		if ( $old_id > 0 ) {
			$map['posts'][ $old_id ] = (int) $new_id;
		}
		++$imported;

		foreach ( $wp_item->postmeta as $pm ) {
			$mk = (string) $pm->meta_key;
			$mv = maybe_unserialize( (string) $pm->meta_value );
			if ( in_array( $mk, array( '_edit_lock', '_edit_last' ), true ) ) {
				continue;
			}
			if ( '_thumbnail_id' === $mk && isset( $map['posts'][ absint( $mv ) ] ) ) {
				$mv = $map['posts'][ absint( $mv ) ];
			} elseif ( '_product_image_gallery' === $mk ) {
				$mv = gradientthemes_fpe_remap_gallery_ids( $mv, $map['posts'] );
			}
			update_post_meta( $new_id, $mk, $mv );
		}

		$tax_buckets = array();
		foreach ( $item->category as $cat ) {
			$attrs = $cat->attributes();
			$tax   = isset( $attrs['domain'] ) ? sanitize_key( (string) $attrs['domain'] ) : '';
			$tslug = isset( $attrs['nicename'] ) ? sanitize_title( (string) $attrs['nicename'] ) : sanitize_title( (string) $cat );
			if ( $tax && taxonomy_exists( $tax ) ) {
				$exists = term_exists( $tslug, $tax );
				if ( ! $exists ) {
					$exists = wp_insert_term( sanitize_text_field( (string) $cat ), $tax, array( 'slug' => $tslug ) );
				}
				if ( ! is_wp_error( $exists ) && ! empty( $exists['term_id'] ) ) {
					$tax_buckets[ $tax ][] = (int) $exists['term_id'];
				}
			}
		}
		foreach ( $tax_buckets as $tax => $tids ) {
			wp_set_object_terms( $new_id, $tids, $tax );
		}
	}

	foreach ( $nav_items as $item ) {
		$wp_item   = $item->children( $wp_ns );
		$menu_name = '';
		foreach ( $item->category as $cat ) {
			$attrs = $cat->attributes();
			if ( isset( $attrs['domain'] ) && 'nav_menu' === (string) $attrs['domain'] ) {
				$menu_name = sanitize_text_field( (string) $cat );
				break;
			}
		}
		if ( '' === $menu_name ) {
			continue;
		}
		$menu_obj = wp_get_nav_menu_object( $menu_name );
		$menu_id  = $menu_obj ? (int) $menu_obj->term_id : (int) wp_create_nav_menu( $menu_name );
		if ( is_wp_error( $menu_id ) || ! $menu_id ) {
			continue;
		}

		$meta = array();
		foreach ( $wp_item->postmeta as $pm ) {
			$meta[ (string) $pm->meta_key ] = (string) $pm->meta_value;
		}
		$item_type = ! empty( $meta['_menu_item_type'] ) ? sanitize_key( $meta['_menu_item_type'] ) : 'custom';
		$obj_type  = ! empty( $meta['_menu_item_object'] ) ? sanitize_key( $meta['_menu_item_object'] ) : 'custom';
		$obj_id    = ! empty( $meta['_menu_item_object_id'] ) ? absint( $meta['_menu_item_object_id'] ) : 0;

		if ( 'post_type' === $item_type && isset( $map['posts'][ $obj_id ] ) ) {
			$obj_id = $map['posts'][ $obj_id ];
		} elseif ( 'taxonomy' === $item_type && isset( $map['terms'][ $obj_id ] ) ) {
			$obj_id = $map['terms'][ $obj_id ];
		}

		$nid = wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'     => sanitize_text_field( (string) $item->title ),
				'menu-item-type'      => $item_type,
				'menu-item-object'    => $obj_type,
				'menu-item-object-id' => $obj_id,
				'menu-item-url'       => ! empty( $meta['_menu_item_url'] ) ? esc_url_raw( $meta['_menu_item_url'] ) : '',
				'menu-item-position'  => absint( (string) $wp_item->menu_order ),
				'menu-item-status'    => 'publish',
			)
		);
		if ( ! is_wp_error( $nid ) && $nid ) {
			++$imported;
		}
	}

	// Remap XML termmeta (e.g. WooCommerce product_cat `thumbnail_id`) now that attachments are imported.
	foreach ( $wp_root->term as $term ) {
		$tax  = sanitize_key( (string) $term->term_taxonomy );
		$slug = sanitize_title( (string) $term->term_slug );
		if ( ! $tax || ! $slug || ! taxonomy_exists( $tax ) ) {
			continue;
		}
		$existing_term = term_exists( $slug, $tax );
		if ( ! $existing_term || is_wp_error( $existing_term ) || empty( $existing_term['term_id'] ) ) {
			continue;
		}
		$tid = (int) $existing_term['term_id'];
		foreach ( $term->termmeta as $tm ) {
			$tmk = sanitize_key( (string) $tm->meta_key );
			$tmv = maybe_unserialize( (string) $tm->meta_value );
			if ( 'thumbnail_id' === $tmk && isset( $map['posts'][ absint( $tmv ) ] ) ) {
				update_term_meta( $tid, 'thumbnail_id', (int) $map['posts'][ absint( $tmv ) ] );
			}
		}
	}

	wp_defer_term_counting( false );
	wp_defer_comment_counting( false );

	return array(
		'imported' => $imported,
		/* translators: 1: total imported items, 2: imported media attachments */
		'message'  => sprintf( __( 'Imported %1$d content items from XML (%2$d images).', 'gradientthemes-frontpage-elements' ), $imported, $media_imported ),
	);
}

/**
 * Remap attachment/post IDs inside Customizer theme_mods (single IDs and JSON repeaters like Team & Banners).
 *
 * @param string $mod_key  Theme mod key.
 * @param mixed  $mod_val  Theme mod value.
 * @param array  $post_map Old-to-new post/attachment ID map.
 * @return mixed
 */
function gradientthemes_fpe_remap_mod_attachments( $mod_key, $mod_val, $post_map ) {
	if ( empty( $post_map ) || ! is_array( $post_map ) ) {
		return $mod_val;
	}

	// Single numeric attachment/page ID mods.
	if (
		'custom_logo' === $mod_key
		|| 'site_icon' === $mod_key
		|| 'tb_hs_select_page_id' === $mod_key
		|| preg_match( '/_(img|image|photo|logo|banner_img|page_id)$/', (string) $mod_key )
	) {
		if ( is_numeric( $mod_val ) && absint( $mod_val ) > 0 ) {
			$old_id = absint( $mod_val );
			return isset( $post_map[ $old_id ] ) ? (int) $post_map[ $old_id ] : $old_id;
		}
	}

	// JSON repeater strings (e.g. tb_hs_team_members, tb_hs_banner1_items, tb_hs_banner2_items).
	if ( is_string( $mod_val ) && '' !== $mod_val && ( '[' === $mod_val[0] || '{' === $mod_val[0] ) ) {
		$decoded = json_decode( $mod_val, true );
		if ( is_array( $decoded ) ) {
			$changed    = false;
			$image_keys = array( 'image', 'photo', 'img', 'attachment_id', 'thumbnail_id', 'image_id' );
			array_walk_recursive(
				$decoded,
				static function ( &$val, $key ) use ( $post_map, $image_keys, &$changed ) {
					if ( in_array( (string) $key, $image_keys, true ) && is_numeric( $val ) && absint( $val ) > 0 ) {
						$old_id = absint( $val );
						if ( isset( $post_map[ $old_id ] ) ) {
							$val     = (int) $post_map[ $old_id ];
							$changed = true;
						}
					}
				}
			);
			if ( $changed ) {
				return wp_json_encode( $decoded );
			}
		}
	}

	return $mod_val;
}

/**
 * Import Customizer & theme options from `options.json` or `customizer.dat`.
 *
 * @param string $file_path Path to options file.
 * @param array  $map       ID map from content step.
 * @return array{updated:int,message:string}
 */
function gradientthemes_fpe_import_options_file( $file_path, $map ) {
	$raw     = gradientthemes_fpe_read_local_file( $file_path );
	$ext     = strtolower( pathinfo( $file_path, PATHINFO_EXTENSION ) );
	$updated = 0;
	$mods    = array();
	$opts    = array();
	$menus   = array();

	if ( 'dat' === $ext ) {
		// Reject any serialized PHP objects before decoding legacy Customizer .dat files.
		$parsed = ( '' !== $raw && ! preg_match( '/(?:^|[;{}])[OC]:\d+:/', $raw ) )
			? maybe_unserialize( $raw )
			: array();
		if ( is_array( $parsed ) ) {
			if ( ! empty( $parsed['mods'] ) && is_array( $parsed['mods'] ) ) {
				$mods = $parsed['mods'];
			}
			if ( ! empty( $parsed['options'] ) && is_array( $parsed['options'] ) ) {
				$opts = $parsed['options'];
			}
		}
	} else {
		$parsed = json_decode( $raw, true );
		if ( is_array( $parsed ) ) {
			if ( ! empty( $parsed['menus'] ) && is_array( $parsed['menus'] ) ) {
				$menus = $parsed['menus'];
			} elseif ( ! empty( $parsed['menu'] ) && is_array( $parsed['menu'] ) ) {
				$menus = $parsed['menu'];
			}
			if ( ! empty( $parsed['options'] ) && is_array( $parsed['options'] ) ) {
				$opts = $parsed['options'];
				foreach ( $opts as $k => $v ) {
					if ( 0 === strpos( $k, 'theme_mods_' ) && is_array( $v ) ) {
						$mods = $v;
						break;
					}
				}
			}
			if ( empty( $mods ) && ! empty( $parsed['mods'] ) && is_array( $parsed['mods'] ) ) {
				$mods = $parsed['mods'];
			} elseif ( empty( $mods ) && empty( $opts ) ) {
				$mods = $parsed;
			}
		}
	}

	// Apply theme mods to the currently active theme.
	foreach ( $mods as $mod_key => $mod_val ) {
		if ( is_int( $mod_key ) || 'custom_css_post_id' === $mod_key ) {
			continue;
		}
		if ( 'nav_menu_locations' === $mod_key && is_array( $mod_val ) ) {
			$remapped = array();
			foreach ( $mod_val as $loc => $old_mid ) {
				$old_mid                 = absint( $old_mid );
				$remapped[ $loc ]        = isset( $map['menus'][ $old_mid ] ) ? $map['menus'][ $old_mid ] : $old_mid;
			}
			set_theme_mod( 'nav_menu_locations', $remapped );
			++$updated;
			continue;
		}
		$mod_val = gradientthemes_fpe_remap_mod_attachments( $mod_key, $mod_val, isset( $map['posts'] ) ? $map['posts'] : array() );
		set_theme_mod( $mod_key, $mod_val );
		++$updated;
	}

	// Remap explicit menu locations (supports both old menu IDs and exported menu slugs).
	if ( ! empty( $menus ) ) {
		$existing_locs = get_theme_mod( 'nav_menu_locations', array() );
		if ( ! is_array( $existing_locs ) ) {
			$existing_locs = array();
		}
		foreach ( $menus as $loc => $menu_ref ) {
			$loc_key = sanitize_key( $loc );
			if ( is_numeric( $menu_ref ) ) {
				$old_mid = absint( $menu_ref );
				if ( isset( $map['menus'][ $old_mid ] ) ) {
					$existing_locs[ $loc_key ] = $map['menus'][ $old_mid ];
				}
			} elseif ( is_string( $menu_ref ) && '' !== $menu_ref ) {
				$menu_obj = wp_get_nav_menu_object( sanitize_title( $menu_ref ) );
				if ( $menu_obj instanceof WP_Term ) {
					$existing_locs[ $loc_key ] = (int) $menu_obj->term_id;
				}
			}
		}
		set_theme_mod( 'nav_menu_locations', $existing_locs );
	}

	// Apply safe whitelisted site options.
	$safe_options = array(
		'blogdescription',
		'posts_per_page',
		'show_on_front',
		'page_on_front',
		'page_for_posts',
		'woocommerce_shop_page_id',
	);
	foreach ( $safe_options as $opt_key ) {
		if ( ! array_key_exists( $opt_key, $opts ) ) {
			continue;
		}
		$val = $opts[ $opt_key ];
		if ( in_array( $opt_key, array( 'page_on_front', 'page_for_posts', 'woocommerce_shop_page_id' ), true ) ) {
			$old_pid = absint( $val );
			$val     = isset( $map['posts'][ $old_pid ] ) ? $map['posts'][ $old_pid ] : $old_pid;
		}
		update_option( $opt_key, $val );
		++$updated;
	}

	return array(
		'updated' => $updated,
		/* translators: %d: number of settings applied */
		'message' => sprintf( __( 'Applied %d Customizer & theme settings.', 'gradientthemes-frontpage-elements' ), $updated ),
	);
}

/**
 * Import widgets from `widgets.json` (Advanced Import format) or `widgets.wie`.
 *
 * @param string $file_path Path to widgets file.
 * @param array  $map       ID map from content step.
 * @return array{imported:int,message:string}
 */
function gradientthemes_fpe_import_widgets_file( $file_path, $map ) {
	$raw  = gradientthemes_fpe_read_local_file( $file_path );
	$data = json_decode( $raw, true );
	if ( ! is_array( $data ) ) {
		return array(
			'imported' => 0,
			'message'  => __( 'Invalid widgets file format.', 'gradientthemes-frontpage-elements' ),
		);
	}

	$imported = 0;

	// Format A: Advanced Import (`widget_positions` + `widget_options`).
	if ( isset( $data['widget_positions'] ) && isset( $data['widget_options'] ) ) {
		if ( is_array( $data['widget_options'] ) ) {
			foreach ( $data['widget_options'] as $id_base => $instances ) {
				if ( ! is_array( $instances ) ) {
					continue;
				}
				if ( 'nav_menu' === $id_base ) {
					foreach ( $instances as $inst_key => $inst_val ) {
						if ( is_array( $inst_val ) && ! empty( $inst_val['nav_menu'] ) ) {
							$old_mid = absint( $inst_val['nav_menu'] );
							if ( isset( $map['menus'][ $old_mid ] ) ) {
								$instances[ $inst_key ]['nav_menu'] = $map['menus'][ $old_mid ];
							}
						}
					}
				}
				update_option( 'widget_' . sanitize_key( $id_base ), $instances );
				++$imported;
			}
		}
		if ( is_array( $data['widget_positions'] ) ) {
			update_option( 'sidebars_widgets', $data['widget_positions'] );
		}
	} else {
		// Format B: Standard `.wie` format (`sidebar_id => { widget_id-num => settings }`).
		$sidebars_widgets = get_option( 'sidebars_widgets', array() );
		if ( ! is_array( $sidebars_widgets ) ) {
			$sidebars_widgets = array();
		}

		foreach ( $data as $sidebar_id => $widgets ) {
			if ( ! is_array( $widgets ) ) {
				continue;
			}
			$sidebar_id = sanitize_key( $sidebar_id );
			if ( ! isset( $sidebars_widgets[ $sidebar_id ] ) || ! is_array( $sidebars_widgets[ $sidebar_id ] ) ) {
				$sidebars_widgets[ $sidebar_id ] = array();
			}

			foreach ( $widgets as $widget_instance_id => $instance ) {
				if ( ! is_array( $instance ) ) {
					continue;
				}
				$id_base = preg_replace( '/-[0-9]+$/', '', $widget_instance_id );
				$option  = get_option( 'widget_' . $id_base, array() );
				if ( ! is_array( $option ) ) {
					$option = array();
				}
				$option['_multiwidget'] = 1;

				if ( 'nav_menu' === $id_base && ! empty( $instance['nav_menu'] ) ) {
					$old_mid = absint( $instance['nav_menu'] );
					if ( isset( $map['menus'][ $old_mid ] ) ) {
						$instance['nav_menu'] = $map['menus'][ $old_mid ];
					}
				}

				$keys      = array_filter( array_keys( $option ), 'is_int' );
				$next_key  = empty( $keys ) ? 2 : ( max( $keys ) + 1 );
				$option[ $next_key ] = $instance;
				update_option( 'widget_' . $id_base, $option );

				$sidebars_widgets[ $sidebar_id ][] = $id_base . '-' . $next_key;
				++$imported;
			}
		}

		update_option( 'sidebars_widgets', $sidebars_widgets );
	}

	return array(
		'imported' => $imported,
		/* translators: %d: number of widget groups/items imported */
		'message'  => sprintf( __( 'Imported %d widget entries.', 'gradientthemes-frontpage-elements' ), $imported ),
	);
}

/**
 * Skip WooCommerce guided setup wizard & activation redirect flags.
 */
function gradientthemes_fpe_skip_woocommerce_guided_setup() {
	delete_transient( '_wc_activation_redirect' );

	$onboarding = get_option( 'woocommerce_onboarding_profile', array() );
	if ( ! is_array( $onboarding ) ) {
		$onboarding = array();
	}
	$onboarding['skipped']   = true;
	$onboarding['completed'] = true;
	update_option( 'woocommerce_onboarding_profile', $onboarding );
	update_option( 'woocommerce_task_list_hidden', 'yes' );
	update_option( 'woocommerce_task_list_complete', 'yes' );
}

/**
 * Prevent WooCommerce from hijacking redirects into its setup wizard on demo screens.
 */
function gradientthemes_fpe_prevent_woo_wizard_redirect( $prevent ) {
	if ( wp_doing_ajax() ) {
		return true;
	}
	if ( isset( $_GET['page'] ) && in_array( sanitize_key( wp_unslash( $_GET['page'] ) ), array( 'gradientthemes-fpe-demos', 'horizon-store-info' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return true;
	}
	return $prevent;
}
add_filter( 'woocommerce_prevent_automatic_wizard_redirect', 'gradientthemes_fpe_prevent_woo_wizard_redirect', 999 );

/**
 * AJAX handler to install (if needed) and activate WooCommerce before demo import.
 */
function gradientthemes_fpe_ajax_setup_woocommerce() {
	check_ajax_referer( 'gradientthemes_fpe_demo_import', 'nonce' );

	$plugin_file = 'woocommerce/woocommerce.php';
	$status      = gradientthemes_fpe_get_woocommerce_status();

	if ( 'active' === $status ) {
		gradientthemes_fpe_skip_woocommerce_guided_setup();
		wp_send_json_success(
			array( 'message' => esc_html__( 'WooCommerce is already active.', 'gradientthemes-frontpage-elements' ) )
		);
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	// Capture any stray output from plugin install/activation so AJAX JSON stays clean.
	ob_start();

	if ( 'not_installed' === $status ) {
		if ( ! current_user_can( 'install_plugins' ) ) {
			ob_end_clean();
			wp_send_json_error(
				array( 'message' => esc_html__( 'You do not have permission to install plugins.', 'gradientthemes-frontpage-elements' ) ),
				403
			);
		}

		$api = plugins_api(
			'plugin_information',
			array(
				'slug'   => 'woocommerce',
				'fields' => array( 'sections' => false ),
			)
		);

		if ( is_wp_error( $api ) || empty( $api->download_link ) ) {
			ob_end_clean();
			wp_send_json_error(
				array(
					'message' => is_wp_error( $api )
						? $api->get_error_message()
						: esc_html__( 'Could not download WooCommerce from WordPress.org.', 'gradientthemes-frontpage-elements' ),
				)
			);
		}

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Plugin_Upgrader( $skin );
		$result   = $upgrader->install( $api->download_link );

		if ( is_wp_error( $result ) ) {
			ob_end_clean();
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		if ( false === $result ) {
			ob_end_clean();
			wp_send_json_error(
				array( 'message' => esc_html__( 'WooCommerce installation failed. Please check filesystem permissions.', 'gradientthemes-frontpage-elements' ) )
			);
		}
	}

	if ( ! current_user_can( 'activate_plugins' ) ) {
		ob_end_clean();
		wp_send_json_error(
			array( 'message' => esc_html__( 'You do not have permission to activate plugins.', 'gradientthemes-frontpage-elements' ) ),
			403
		);
	}

	add_filter( 'woocommerce_enable_setup_wizard', '__return_false', 999 );
	add_filter( 'woocommerce_prevent_automatic_wizard_redirect', '__return_true', 999 );

	global $wpdb;
	$prev_suppress = $wpdb->suppress_errors( true );

	// Activate silently to avoid unexpected output errors during AJAX activation,
	// then invoke WC_Install::install() directly so all DB tables exist immediately.
	$activated = activate_plugin( $plugin_file, '', false, true );
	if ( ! is_wp_error( $activated ) ) {
		if ( ! class_exists( 'WC_Install' ) && file_exists( WP_PLUGIN_DIR . '/woocommerce/includes/class-wc-install.php' ) ) {
			include_once WP_PLUGIN_DIR . '/woocommerce/includes/class-wc-install.php';
		}
		if ( class_exists( 'WC_Install' ) && method_exists( 'WC_Install', 'install' ) ) {
			WC_Install::install();
		}
	}
	$wpdb->suppress_errors( $prev_suppress );
	gradientthemes_fpe_skip_woocommerce_guided_setup();

	ob_end_clean();

	if ( is_wp_error( $activated ) ) {
		wp_send_json_error( array( 'message' => $activated->get_error_message() ) );
	}

	wp_send_json_success(
		array( 'message' => esc_html__( 'WooCommerce activated successfully.', 'gradientthemes-frontpage-elements' ) )
	);
}
add_action( 'wp_ajax_gradientthemes_fpe_setup_woocommerce', 'gradientthemes_fpe_ajax_setup_woocommerce' );

/**
 * Safely delete a temporary demo upload directory strictly inside `gt-fpe-demo-uploads`.
 *
 * @param string $dir Directory path to remove.
 */
function gradientthemes_fpe_cleanup_upload_dir( $dir ) {
	$uploads  = wp_upload_dir();
	$base     = realpath( trailingslashit( $uploads['basedir'] ) . 'gt-fpe-demo-uploads' );
	$resolved = realpath( $dir );

	if ( ! $base || ! $resolved || 0 !== strpos( $resolved, $base . DIRECTORY_SEPARATOR ) ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	WP_Filesystem();
	global $wp_filesystem;
	if ( $wp_filesystem instanceof WP_Filesystem_Base ) {
		$wp_filesystem->delete( $resolved, true );
	}
}

/**
 * Scan an extracted directory (and 1 nested folder, ignoring __MACOSX) for demo files.
 *
 * @param string $root_dir      Extracted root folder.
 * @param string $default_title Fallback title.
 * @return array
 */
function gradientthemes_fpe_scan_extracted_demo( $root_dir, $default_title ) {
	$search_dirs = array( trailingslashit( $root_dir ) );

	$entries = is_dir( $root_dir ) ? scandir( $root_dir ) : false;
	if ( is_array( $entries ) ) {
		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry || '__MACOSX' === $entry || '.' === $entry[0] ) {
				continue;
			}
			$sub = trailingslashit( $root_dir ) . $entry;
			if ( is_dir( $sub ) ) {
				$search_dirs[] = trailingslashit( $sub );
			}
		}
	}

	$files = array(
		'content' => '',
		'options' => '',
		'widgets' => '',
	);
	$meta  = array();

	foreach ( $search_dirs as $dir ) {
		// Metadata.
		if ( empty( $meta ) ) {
			foreach ( array( 'demo.json', 'manifest.json' ) as $mf ) {
				if ( file_exists( $dir . $mf ) ) {
					$decoded = json_decode( gradientthemes_fpe_read_local_file( $dir . $mf ), true );
					if ( is_array( $decoded ) ) {
						$meta = $decoded;
						break;
					}
				}
			}
		}

		// Standard exact filenames first.
		if ( '' === $files['content'] ) {
			foreach ( array( 'content.xml', 'content.json' ) as $f ) {
				if ( file_exists( $dir . $f ) ) {
					$files['content'] = $dir . $f;
					break;
				}
			}
		}
		if ( '' === $files['options'] ) {
			foreach ( array( 'options.json', 'customizer.dat' ) as $f ) {
				if ( file_exists( $dir . $f ) ) {
					$files['options'] = $dir . $f;
					break;
				}
			}
		}
		if ( '' === $files['widgets'] ) {
			foreach ( array( 'widgets.json', 'widgets.wie' ) as $f ) {
				if ( file_exists( $dir . $f ) ) {
					$files['widgets'] = $dir . $f;
					break;
				}
			}
		}

		// Fallback by extension (e.g. WordPress export named `my-site.xml`, `theme.dat`, `site.wie`).
		$dir_items = is_dir( $dir ) ? scandir( $dir ) : false;
		if ( is_array( $dir_items ) ) {
			foreach ( $dir_items as $fname ) {
				if ( '.' === $fname || '..' === $fname || '.' === $fname[0] ) {
					continue;
				}
				$fpath = $dir . $fname;
				if ( ! is_file( $fpath ) ) {
					continue;
				}
				$ext = strtolower( pathinfo( $fname, PATHINFO_EXTENSION ) );
				if ( '' === $files['content'] && 'xml' === $ext ) {
					$files['content'] = $fpath;
				} elseif ( '' === $files['options'] && 'dat' === $ext ) {
					$files['options'] = $fpath;
				} elseif ( '' === $files['widgets'] && 'wie' === $ext ) {
					$files['widgets'] = $fpath;
				}
			}
		}
	}

	return array(
		'slug'       => 'custom-zip',
		'dir'        => trailingslashit( $root_dir ),
		'title'      => ! empty( $meta['title'] ) ? sanitize_text_field( $meta['title'] ) : $default_title,
		'front_page' => ! empty( $meta['front_page'] ) ? sanitize_text_field( $meta['front_page'] ) : '',
		'blog_page'  => ! empty( $meta['blog_page'] ) ? sanitize_text_field( $meta['blog_page'] ) : '',
		'files'      => $files,
		'has_files'  => ( '' !== $files['content'] || '' !== $files['options'] || '' !== $files['widgets'] ),
	);
}

/**
 * Transient key for a user-uploaded custom demo ZIP.
 *
 * @param string $upload_id Upload ID.
 * @return string
 */
function gradientthemes_fpe_zip_transient_key( $upload_id ) {
	return 'gt_fpe_zip_' . get_current_user_id() . '_' . sanitize_key( $upload_id );
}

/**
 * AJAX handler to upload and extract a custom exported demo .zip archive.
 */
function gradientthemes_fpe_ajax_upload_demo_zip() {
	check_ajax_referer( 'gradientthemes_fpe_demo_import', 'nonce' );

	if ( ! current_user_can( 'import' ) || ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array( 'message' => esc_html__( 'You do not have permission to upload demo archives.', 'gradientthemes-frontpage-elements' ) ),
			403
		);
	}

	if ( empty( $_FILES['demo_zip'] ) || ! isset( $_FILES['demo_zip']['error'] ) ) {
		wp_send_json_error(
			array( 'message' => esc_html__( 'No .zip file was received.', 'gradientthemes-frontpage-elements' ) ),
			400
		);
	}

	$file = $_FILES['demo_zip']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
		wp_send_json_error(
			array( 'message' => esc_html__( 'File upload failed. Check your PHP upload_max_filesize / post_max_size limits.', 'gradientthemes-frontpage-elements' ) ),
			400
		);
	}

	$orig_name = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( $file['name'] ) ) : 'custom-demo.zip';
	$ext       = strtolower( pathinfo( $orig_name, PATHINFO_EXTENSION ) );
	if ( 'zip' !== $ext ) {
		wp_send_json_error(
			array( 'message' => esc_html__( 'Only .zip archive files are supported.', 'gradientthemes-frontpage-elements' ) ),
			400
		);
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	WP_Filesystem();

	$uploads   = wp_upload_dir();
	$upload_id = strtolower( wp_generate_password( 12, false, false ) );
	$base_dir  = trailingslashit( $uploads['basedir'] ) . 'gt-fpe-demo-uploads';
	$dest_dir  = trailingslashit( $base_dir ) . $upload_id;

	if ( ! wp_mkdir_p( $dest_dir ) ) {
		wp_send_json_error(
			array( 'message' => esc_html__( 'Could not create temporary extraction directory inside wp-content/uploads.', 'gradientthemes-frontpage-elements' ) ),
			500
		);
	}

	// Handle uploaded ZIP via WordPress core upload API, then extract cleanly.
	$uploaded = wp_handle_upload(
		$file,
		array(
			'test_form' => false,
			'mimes'     => array(
				'zip' => 'application/zip',
			),
		)
	);

	if ( ! is_array( $uploaded ) || ! empty( $uploaded['error'] ) || empty( $uploaded['file'] ) ) {
		gradientthemes_fpe_cleanup_upload_dir( $dest_dir );
		$err_msg = ( is_array( $uploaded ) && ! empty( $uploaded['error'] ) )
			? (string) $uploaded['error']
			: __( 'Could not save uploaded ZIP file.', 'gradientthemes-frontpage-elements' );
		wp_send_json_error(
			array( 'message' => $err_msg ),
			500
		);
	}

	$zip_path = $uploaded['file'];
	$unzipped = unzip_file( $zip_path, $dest_dir );
	wp_delete_file( $zip_path );

	if ( is_wp_error( $unzipped ) ) {
		gradientthemes_fpe_cleanup_upload_dir( $dest_dir );
		wp_send_json_error(
			array( 'message' => $unzipped->get_error_message() ),
			400
		);
	}

	$default_title = gradientthemes_fpe_format_demo_title( pathinfo( $orig_name, PATHINFO_FILENAME ) );
	$demo          = gradientthemes_fpe_scan_extracted_demo( $dest_dir, $default_title );

	if ( empty( $demo['has_files'] ) ) {
		gradientthemes_fpe_cleanup_upload_dir( $dest_dir );
		wp_send_json_error(
			array(
				'message' => esc_html__( 'No importable demo files were found in this ZIP. Expected content.json / content.xml, options.json / customizer.dat, or widgets.json / widgets.wie.', 'gradientthemes-frontpage-elements' ),
			),
			400
		);
	}

	set_transient( gradientthemes_fpe_zip_transient_key( $upload_id ), $demo, HOUR_IN_SECONDS );

	wp_send_json_success(
		array(
			'upload_id'   => $upload_id,
			'title'       => $demo['title'],
			'has_content' => '' !== $demo['files']['content'],
			'has_options' => '' !== $demo['files']['options'],
			'has_widgets' => '' !== $demo['files']['widgets'],
		)
	);
}
add_action( 'wp_ajax_gradientthemes_fpe_upload_demo_zip', 'gradientthemes_fpe_ajax_upload_demo_zip' );

/**
 * Multi-step AJAX handler for Demo Import (`content`, `options`, `widgets`, `finalize`).
 */
function gradientthemes_fpe_ajax_import_demo_step() {
	check_ajax_referer( 'gradientthemes_fpe_demo_import', 'nonce' );

	if ( ! current_user_can( 'import' ) || ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array( 'message' => esc_html__( 'You do not have permission to import demos.', 'gradientthemes-frontpage-elements' ) ),
			403
		);
	}

	if ( 'active' !== gradientthemes_fpe_get_woocommerce_status() ) {
		wp_send_json_error(
			array( 'message' => esc_html__( 'WooCommerce must be installed and activated before importing a demo.', 'gradientthemes-frontpage-elements' ) ),
			400
		);
	}

	$upload_id = isset( $_POST['upload_id'] ) ? sanitize_key( wp_unslash( $_POST['upload_id'] ) ) : '';
	$slug      = isset( $_POST['demo'] ) ? sanitize_file_name( wp_unslash( $_POST['demo'] ) ) : '';
	$step      = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';

	if ( '' !== $upload_id ) {
		$demo = get_transient( gradientthemes_fpe_zip_transient_key( $upload_id ) );
		if ( ! is_array( $demo ) || empty( $demo['dir'] ) || ! is_dir( $demo['dir'] ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Uploaded demo session expired. Please upload your .zip file again.', 'gradientthemes-frontpage-elements' ) ),
				404
			);
		}
		$map_key = gradientthemes_fpe_import_map_key( 'zip_' . $upload_id );
	} else {
		$demos = gradientthemes_fpe_get_existing_demos();
		if ( '' === $slug || ! isset( $demos[ $slug ] ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Selected demo was not found.', 'gradientthemes-frontpage-elements' ) ),
				404
			);
		}
		$demo    = $demos[ $slug ];
		if ( ! empty( $demo['is_pro'] ) && ! gradientthemes_fpe_demo_is_pro_active() ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'This demo requires the Pro version.', 'gradientthemes-frontpage-elements' ) ),
				403
			);
		}
		$map_key = gradientthemes_fpe_import_map_key( $slug );
	}
	$map     = get_transient( $map_key );
	if ( ! is_array( $map ) ) {
		$map = array(
			'posts' => array(),
			'terms' => array(),
			'menus' => array(),
		);
	}

	switch ( $step ) {
		case 'content':
			$map = array(
				'posts' => array(),
				'terms' => array(),
				'menus' => array(),
			);
			$file = $demo['files']['content'];
			if ( '' === $file || ! file_exists( $file ) ) {
				wp_send_json_success( array( 'message' => __( 'No content file to import (skipped).', 'gradientthemes-frontpage-elements' ) ) );
			}
			$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
			$res = ( 'xml' === $ext )
				? gradientthemes_fpe_import_content_xml( $file, $map )
				: gradientthemes_fpe_import_content_json( $file, $map );

			set_transient( $map_key, $map, 30 * MINUTE_IN_SECONDS );
			wp_send_json_success( $res );
			break;

		case 'options':
			$file = $demo['files']['options'];
			if ( '' === $file || ! file_exists( $file ) ) {
				wp_send_json_success( array( 'message' => __( 'No options file to import (skipped).', 'gradientthemes-frontpage-elements' ) ) );
			}
			$res = gradientthemes_fpe_import_options_file( $file, $map );
			wp_send_json_success( $res );
			break;

		case 'widgets':
			$file = $demo['files']['widgets'];
			if ( '' === $file || ! file_exists( $file ) ) {
				wp_send_json_success( array( 'message' => __( 'No widgets file to import (skipped).', 'gradientthemes-frontpage-elements' ) ) );
			}
			$res = gradientthemes_fpe_import_widgets_file( $file, $map );
			wp_send_json_success( $res );
			break;

		case 'finalize':
			// If demo.json names a front page or a Home Sections template page exists, wire it cleanly.
			if ( '' !== $demo['front_page'] ) {
				$fp = gradientthemes_fpe_find_existing_post( $demo['front_page'], 'page' );
				if ( $fp instanceof WP_Post ) {
					update_option( 'show_on_front', 'page' );
					update_option( 'page_on_front', (int) $fp->ID );
				}
			}
			if ( '' !== $demo['blog_page'] ) {
				$bp = gradientthemes_fpe_find_existing_post( $demo['blog_page'], 'page' );
				if ( $bp instanceof WP_Post ) {
					update_option( 'page_for_posts', (int) $bp->ID );
				}
			}

			delete_transient( $map_key );
			if ( '' !== $upload_id ) {
				if ( ! empty( $demo['dir'] ) ) {
					gradientthemes_fpe_cleanup_upload_dir( $demo['dir'] );
				}
				delete_transient( gradientthemes_fpe_zip_transient_key( $upload_id ) );
			}
			if ( function_exists( 'wc_update_product_lookup_tables' ) ) {
				wc_update_product_lookup_tables();
			}
			flush_rewrite_rules();

			wp_send_json_success(
				array(
					'message'  => __( 'Demo finalized successfully.', 'gradientthemes-frontpage-elements' ),
					'site_url' => home_url( '/' ),
				)
			);
			break;

		default:
			wp_send_json_error(
				array( 'message' => esc_html__( 'Unknown import step.', 'gradientthemes-frontpage-elements' ) ),
				400
			);
	}
}
add_action( 'wp_ajax_gradientthemes_fpe_import_demo_step', 'gradientthemes_fpe_ajax_import_demo_step' );

/**
 * Export the current WordPress site (content, bundled Media Library images, Customizer options,
 * menus, and widgets) as a portable, ready-to-import Demo .zip archive.
 */
function gradientthemes_fpe_handle_export_demo_zip() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to export demo content.', 'gradientthemes-frontpage-elements' ), 403 );
	}
	check_admin_referer( 'gradientthemes_fpe_export_demo_zip' );

	if ( ! class_exists( 'ZipArchive' ) ) {
		wp_die( esc_html__( 'PHP ZipArchive extension is required to export a demo ZIP.', 'gradientthemes-frontpage-elements' ) );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';

	$tmp_zip = wp_tempnam( 'gt-demo-export.zip' );
	if ( ! $tmp_zip ) {
		wp_die( esc_html__( 'Could not create temporary ZIP file.', 'gradientthemes-frontpage-elements' ) );
	}

	$zip = new ZipArchive();
	if ( true !== $zip->open( $tmp_zip, ZipArchive::OVERWRITE | ZipArchive::CREATE ) ) {
		wp_delete_file( $tmp_zip );
		wp_die( esc_html__( 'Could not open temporary ZIP archive for writing.', 'gradientthemes-frontpage-elements' ) );
	}

	// 1. Collect posts, pages, WooCommerce products, nav menu items, and theme CPTs.
	$export_types = array( 'page', 'post', 'product', 'nav_menu_item' );
	$extra_cpts   = get_post_types(
		array(
			'_builtin' => false,
			'public'   => true,
		),
		'names'
	);
	foreach ( $extra_cpts as $cpt ) {
		if ( ! in_array( $cpt, $export_types, true ) && 'product_variation' !== $cpt ) {
			$export_types[] = $cpt;
		}
	}

	$content_data   = array( 'attachment' => array() );
	$attachment_ids = array();
	$skip_meta      = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_pingme', '_encloseme' );

	foreach ( $export_types as $post_type ) {
		if ( ! post_type_exists( $post_type ) ) {
			continue;
		}
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => 'menu_order ID',
				'order'          => 'ASC',
			)
		);
		if ( empty( $posts ) ) {
			continue;
		}

		$content_data[ $post_type ] = array();
		$taxonomies                 = get_object_taxonomies( $post_type, 'names' );

		foreach ( $posts as $post_obj ) {
			$raw_meta   = get_post_meta( $post_obj->ID );
			$clean_meta = array();
			foreach ( $raw_meta as $mk => $vals ) {
				if ( in_array( $mk, $skip_meta, true ) || empty( $vals ) ) {
					continue;
				}
				$val               = maybe_unserialize( $vals[0] );
				$clean_meta[ $mk ] = $val;

				if ( '_thumbnail_id' === $mk && absint( $val ) > 0 ) {
					$attachment_ids[ absint( $val ) ] = true;
				} elseif ( '_product_image_gallery' === $mk && is_string( $val ) ) {
					foreach ( array_filter( array_map( 'absint', explode( ',', $val ) ) ) as $gid ) {
						$attachment_ids[ $gid ] = true;
					}
				}
			}

			$terms_map = array();
			foreach ( $taxonomies as $tax ) {
				$post_terms = wp_get_object_terms( $post_obj->ID, $tax );
				if ( is_wp_error( $post_terms ) || empty( $post_terms ) ) {
					continue;
				}
				$terms_map[ $tax ] = array();
				foreach ( $post_terms as $term_obj ) {
					$term_entry = array(
						'term_id' => (int) $term_obj->term_id,
						'name'    => $term_obj->name,
						'slug'    => $term_obj->slug,
					);
					$term_thumb = absint( get_term_meta( $term_obj->term_id, 'thumbnail_id', true ) );
					if ( $term_thumb > 0 ) {
						$term_entry['thumbnail_id']    = $term_thumb;
						$attachment_ids[ $term_thumb ] = true;
					}
					$terms_map[ $tax ][] = $term_entry;
				}
			}

			$content_data[ $post_type ][] = array(
				'post_id'      => (int) $post_obj->ID,
				'post_title'   => $post_obj->post_title,
				'post_name'    => $post_obj->post_name,
				'post_status'  => $post_obj->post_status,
				'post_content' => $post_obj->post_content,
				'post_excerpt' => $post_obj->post_excerpt,
				'menu_order'   => (int) $post_obj->menu_order,
				'meta'         => $clean_meta,
				'terms'        => $terms_map,
			);
		}
	}

	// Export all product categories (including thumbnails) so category grids import with images.
	if ( taxonomy_exists( 'product_cat' ) ) {
		$prod_cats = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $prod_cats ) && ! empty( $prod_cats ) ) {
			$content_data['terms']['product_cat'] = array();
			foreach ( $prod_cats as $cat_obj ) {
				$cat_thumb = absint( get_term_meta( $cat_obj->term_id, 'thumbnail_id', true ) );
				$cat_entry = array(
					'term_id' => (int) $cat_obj->term_id,
					'name'    => $cat_obj->name,
					'slug'    => $cat_obj->slug,
				);
				if ( $cat_thumb > 0 ) {
					$cat_entry['thumbnail_id']    = $cat_thumb;
					$attachment_ids[ $cat_thumb ] = true;
				}
				$content_data['terms']['product_cat'][] = $cat_entry;
			}
		}
	}

	// Include Custom Logo and all Media Library image attachments so banners/inline images export cleanly.
	$custom_logo_id = absint( get_theme_mod( 'custom_logo', 0 ) );
	if ( $custom_logo_id > 0 ) {
		$attachment_ids[ $custom_logo_id ] = true;
	}
	$all_media_ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $all_media_ids as $mid ) {
		$attachment_ids[ absint( $mid ) ] = true;
	}

	// 2. Bundle each image file inside `images/` in the ZIP and record it in `content.json`.
	$used_names = array();
	foreach ( array_keys( $attachment_ids ) as $att_id ) {
		$att_post = get_post( $att_id );
		if ( ! ( $att_post instanceof WP_Post ) || 'attachment' !== $att_post->post_type ) {
			continue;
		}
		$file_on_disk = get_attached_file( $att_id );
		$att_url      = wp_get_attachment_url( $att_id );
		$rel_zip_path = '';

		if ( $file_on_disk && is_file( $file_on_disk ) && is_readable( $file_on_disk ) ) {
			$base = sanitize_file_name( wp_basename( $file_on_disk ) );
			if ( '' === $base ) {
				$base = 'image-' . $att_id . '.jpg';
			}
			$zip_filename = $base;
			if ( isset( $used_names[ strtolower( $zip_filename ) ] ) ) {
				$ext          = pathinfo( $base, PATHINFO_EXTENSION );
				$stem         = pathinfo( $base, PATHINFO_FILENAME );
				$zip_filename = $stem . '-' . $att_id . ( $ext ? '.' . $ext : '' );
			}
			$used_names[ strtolower( $zip_filename ) ] = true;
			$rel_zip_path                             = 'images/' . $zip_filename;
			$zip->addFile( $file_on_disk, $rel_zip_path );
		}

		$content_data['attachment'][] = array(
			'post_id'    => (int) $att_id,
			'post_title' => $att_post->post_title,
			'file'       => $rel_zip_path,
			'guid'       => $att_url ? $att_url : '',
		);
	}

	$zip->addFromString( 'content.json', wp_json_encode( $content_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );

	// 3. Export Customizer theme_mods, menu location slugs, and reading options into `options.json`.
	$theme_mods = get_theme_mods();
	if ( ! is_array( $theme_mods ) ) {
		$theme_mods = array();
	}
	$menu_locations = array();
	if ( ! empty( $theme_mods['nav_menu_locations'] ) && is_array( $theme_mods['nav_menu_locations'] ) ) {
		foreach ( $theme_mods['nav_menu_locations'] as $loc => $menu_term_id ) {
			$term = get_term( absint( $menu_term_id ), 'nav_menu' );
			if ( $term instanceof WP_Term ) {
				$menu_locations[ sanitize_key( $loc ) ] = $term->slug;
			}
		}
	}
	unset( $theme_mods['nav_menu_locations'] );

	$front_page_id   = absint( get_option( 'page_on_front', 0 ) );
	$blog_page_id    = absint( get_option( 'page_for_posts', 0 ) );
	$front_page_slug = $front_page_id ? (string) get_post_field( 'post_name', $front_page_id ) : '';
	$blog_page_slug  = $blog_page_id ? (string) get_post_field( 'post_name', $blog_page_id ) : '';

	$options_data = array(
		'mods'    => $theme_mods,
		'menus'   => $menu_locations,
		'options' => array(
			'show_on_front'   => get_option( 'show_on_front', 'posts' ),
			'page_on_front'   => $front_page_id,
			'page_for_posts'  => $blog_page_id,
			'posts_per_page'  => absint( get_option( 'posts_per_page', 10 ) ),
			'blogname'        => get_bloginfo( 'name' ),
			'blogdescription' => get_bloginfo( 'description' ),
		),
	);
	$zip->addFromString( 'options.json', wp_json_encode( $options_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );

	// 4. Export active widgets into `widgets.json`.
	$sidebars_widgets = wp_get_sidebars_widgets();
	$widgets_export   = array();
	$widget_cache     = array();
	if ( is_array( $sidebars_widgets ) ) {
		foreach ( $sidebars_widgets as $sidebar_id => $widget_ids ) {
			if ( 'wp_inactive_widgets' === $sidebar_id || 'array_version' === $sidebar_id || ! is_array( $widget_ids ) ) {
				continue;
			}
			foreach ( $widget_ids as $wid ) {
				if ( ! preg_match( '/^(.+)-(\d+)$/', (string) $wid, $m ) ) {
					continue;
				}
				$id_base = $m[1];
				$num     = (int) $m[2];
				if ( ! isset( $widget_cache[ $id_base ] ) ) {
					$widget_cache[ $id_base ] = get_option( 'widget_' . $id_base, array() );
				}
				if ( isset( $widget_cache[ $id_base ][ $num ] ) && is_array( $widget_cache[ $id_base ][ $num ] ) ) {
					$widgets_export[ $sidebar_id ][ $wid ] = $widget_cache[ $id_base ][ $num ];
				}
			}
		}
	}
	$zip->addFromString( 'widgets.json', wp_json_encode( $widgets_export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );

	// 5. Export `demo.json` metadata.
	$demo_meta = array(
		'title'       => get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) : wp_get_theme()->get( 'Name' ),
		'description' => get_bloginfo( 'description' ),
		'demo_url'    => home_url( '/' ),
		'pro'         => false,
		'front_page'  => $front_page_slug,
		'blog_page'   => $blog_page_slug,
		'exported_at' => gmdate( 'c' ),
	);
	$zip->addFromString( 'demo.json', wp_json_encode( $demo_meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );

	$zip->close();

	$download_slug = sanitize_title( get_bloginfo( 'name' ) );
	if ( '' === $download_slug ) {
		$download_slug = sanitize_title( wp_get_theme()->get_stylesheet() );
	}
	$download_name = $download_slug . '-demo-' . gmdate( 'Y-m-d' ) . '.zip';

	// Clear any output buffers before streaming binary ZIP.
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	WP_Filesystem();
	global $wp_filesystem;

	$zip_contents = ( $wp_filesystem && $wp_filesystem->exists( $tmp_zip ) )
		? $wp_filesystem->get_contents( $tmp_zip )
		: '';
	wp_delete_file( $tmp_zip );

	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . $download_name . '"' );
	header( 'Content-Length: ' . strlen( (string) $zip_contents ) );

	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary ZIP download payload.
	echo $zip_contents;
	exit;
}
add_action( 'admin_post_gradientthemes_fpe_export_demo_zip', 'gradientthemes_fpe_handle_export_demo_zip' );
