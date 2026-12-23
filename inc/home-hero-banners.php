<?php
/**
 * Gradient Front Page Elements - Customizer Hero Slides Repeater & Promotional Banners (Banner 1 & Banner 2).
 *
 * Moves content-creating Customizer controls (Hero Slides repeater and Banner 1/2 image+link blocks)
 * out of the theme and into the companion plugin for WordPress.org compliance.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GRADIENTTHEMES_FPE_HERO_MAX' ) ) {
	define( 'GRADIENTTHEMES_FPE_HERO_MAX', 8 );
}

/**
 * Default Hero Slides (migrates any previously saved flat slide theme mods if present).
 *
 * @return array
 */
function gradientthemes_fpe_hero_default_slides() {
	$legacy = array();
	for ( $i = 1; $i <= 5; $i++ ) {
		$img   = absint( get_theme_mod( "tb_hs_hero_slide_{$i}_image", 0 ) );
		$sub   = (string) get_theme_mod( "tb_hs_hero_slide_{$i}_subtitle", '' );
		$title = (string) get_theme_mod( "tb_hs_hero_slide_{$i}_title", '' );
		$text  = (string) get_theme_mod( "tb_hs_hero_slide_{$i}_text", '' );
		$btxt  = (string) get_theme_mod( "tb_hs_hero_slide_{$i}_btn_text", '' );
		$burl  = (string) get_theme_mod( "tb_hs_hero_slide_{$i}_btn_url", '' );
		if ( $img || '' !== $title || '' !== $sub || '' !== $text ) {
			$legacy[] = array(
				'image_id' => $img,
				'subtitle' => $sub,
				'title'    => $title,
				'text'     => $text,
				'btn_text' => $btxt,
				'btn_url'  => $burl,
			);
		}
	}
	if ( ! empty( $legacy ) ) {
		return $legacy;
	}

	$fallback_imgs = array( 0, 0 );
	$recent_posts  = get_posts(
		array(
			'post_type'      => 'post',
			'posts_per_page' => 5,
			'fields'         => 'ids',
			'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	);
	$found_imgs    = array();
	foreach ( $recent_posts as $pid ) {
		$tid = absint( get_post_thumbnail_id( $pid ) );
		if ( $tid && ! in_array( $tid, $found_imgs, true ) ) {
			$found_imgs[] = $tid;
			if ( count( $found_imgs ) >= 2 ) {
				break;
			}
		}
	}
	if ( isset( $found_imgs[0] ) ) {
		$fallback_imgs[0] = $found_imgs[0];
	}
	if ( isset( $found_imgs[1] ) ) {
		$fallback_imgs[1] = $found_imgs[1];
	}

	return array(
		array(
			'image_id' => $fallback_imgs[0],
			'subtitle' => __( 'Sustainably Grown', 'gradientthemes-frontpage-elements' ),
			'title'    => __( 'Bring Nature Home', 'gradientthemes-frontpage-elements' ),
			'text'     => __( 'Hand-picked botanicals and earth-friendly goods for a calmer, greener home.', 'gradientthemes-frontpage-elements' ),
			'btn_text' => __( 'Shop Now', 'gradientthemes-frontpage-elements' ),
			'btn_url'  => '',
		),
		array(
			'image_id' => $fallback_imgs[1],
			'subtitle' => __( 'Zero Waste Living', 'gradientthemes-frontpage-elements' ),
			'title'    => __( 'Rooted in Responsibility', 'gradientthemes-frontpage-elements' ),
			'text'     => __( 'Top brands, official warranty, and fast doorstep delivery.', 'gradientthemes-frontpage-elements' ),
			'btn_text' => __( 'Explore Collection', 'gradientthemes-frontpage-elements' ),
			'btn_url'  => '',
		),
	);
}

/**
 * Decode and sanitize Hero Slides repeater JSON or array.
 *
 * @param mixed $raw JSON string or array.
 * @return array
 */
function gradientthemes_fpe_hero_decode_slides( $raw ) {
	if ( is_array( $raw ) ) {
		$data = $raw;
	} else {
		$data = json_decode( (string) $raw, true );
		if ( ! is_array( $data ) ) {
			$data = json_decode( wp_unslash( (string) $raw ), true );
		}
	}
	if ( ! is_array( $data ) ) {
		return array();
	}
	$out = array();
	foreach ( $data as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$out[] = array(
			'image_id' => isset( $row['image_id'] ) ? absint( $row['image_id'] ) : 0,
			'subtitle' => isset( $row['subtitle'] ) ? sanitize_text_field( $row['subtitle'] ) : '',
			'title'    => isset( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '',
			'text'     => isset( $row['text'] ) ? sanitize_textarea_field( $row['text'] ) : '',
			'btn_text' => isset( $row['btn_text'] ) ? sanitize_text_field( $row['btn_text'] ) : '',
			'btn_url'  => isset( $row['btn_url'] ) ? esc_url_raw( $row['btn_url'] ) : '',
		);
		if ( count( $out ) >= GRADIENTTHEMES_FPE_HERO_MAX ) {
			break;
		}
	}
	return $out;
}

/**
 * Sanitize callback for the Hero Slides repeater setting.
 *
 * @param mixed $value Raw JSON.
 * @return string
 */
function gradientthemes_fpe_hero_sanitize_slides( $value ) {
	return wp_json_encode( gradientthemes_fpe_hero_decode_slides( $value ) );
}

/**
 * Default Hero Slides JSON string.
 *
 * @return string
 */
function gradientthemes_fpe_hero_default_slides_json() {
	return gradientthemes_fpe_hero_sanitize_slides( gradientthemes_fpe_hero_default_slides() );
}

/**
 * Define the Hero Slides repeater Customizer control.
 */
function gradientthemes_fpe_hero_define_repeater_control() {
	if ( class_exists( 'Gradientthemes_FPE_Hero_Repeater_Control' ) ) {
		return;
	}

	/**
	 * Hero slides repeater control.
	 */
	class Gradientthemes_FPE_Hero_Repeater_Control extends WP_Customize_Control { // phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound

		/**
		 * Control type.
		 *
		 * @var string
		 */
		public $type = 'tb_hero_repeater';

		/**
		 * Enqueue media & repeater script.
		 */
		public function enqueue() {
			wp_enqueue_media();
			$js = GRADIENTTHEMES_FPE_DIR . 'assets/js/customizer-hero-repeater.js';
			wp_enqueue_script(
				'gradientthemes-frontpage-elements-hero-repeater',
				GRADIENTTHEMES_FPE_URI . 'assets/js/customizer-hero-repeater.js',
				array( 'customize-controls', 'media-views' ),
				file_exists( $js ) ? filemtime( $js ) : GRADIENTTHEMES_FPE_VERSION,
				true
			);
			wp_localize_script(
				'gradientthemes-frontpage-elements-hero-repeater',
				'tbHeroRepeater',
				array(
					'max'  => GRADIENTTHEMES_FPE_HERO_MAX,
					'l10n' => array(
						'image'       => __( 'Background Image', 'gradientthemes-frontpage-elements' ),
						'select'      => __( 'Select image', 'gradientthemes-frontpage-elements' ),
						'change'      => __( 'Change', 'gradientthemes-frontpage-elements' ),
						'removeImg'   => __( 'Remove image', 'gradientthemes-frontpage-elements' ),
						'subtitle'    => __( 'Small Label', 'gradientthemes-frontpage-elements' ),
						'title'       => __( 'Title', 'gradientthemes-frontpage-elements' ),
						'text'        => __( 'Text', 'gradientthemes-frontpage-elements' ),
						'btnText'     => __( 'Button Text', 'gradientthemes-frontpage-elements' ),
						'btnUrl'      => __( 'Button Link (blank = Shop)', 'gradientthemes-frontpage-elements' ),
						'remove'      => __( 'Remove', 'gradientthemes-frontpage-elements' ),
						'up'          => __( 'Move up', 'gradientthemes-frontpage-elements' ),
						'down'        => __( 'Move down', 'gradientthemes-frontpage-elements' ),
						'slidePrefix' => __( 'Slide', 'gradientthemes-frontpage-elements' ),
						'max'         => __( 'Maximum number of slides reached.', 'gradientthemes-frontpage-elements' ),
					),
				)
			);
		}

		/**
		 * Render control HTML.
		 */
		public function render_content() {
			?>
			<?php if ( $this->label ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<div class="tb-hero-repeater">
				<input type="hidden" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
				<div class="tb-hero-repeater__list"></div>
				<button type="button" class="button tb-hero-repeater__add"><?php echo esc_html__( '+ Add Slide', 'gradientthemes-frontpage-elements' ); ?></button>
			</div>
			<style>
				.tb-hero-repeater__item{border:1px solid #dcdcde;background:#fff;margin:0 0 8px;border-radius:4px}
				.tb-hero-repeater__head{display:flex;align-items:center;gap:6px;padding:8px 10px;cursor:pointer;background:#f6f7f7;border-radius:4px}
				.tb-hero-repeater__thumb{width:28px;height:28px;object-fit:cover;border-radius:3px;flex:0 0 28px}
				.tb-hero-repeater__title{flex:1;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
				.tb-hero-repeater__head .button-link{padding:0 4px;text-decoration:none}
				.tb-hero-repeater__body{padding:10px;display:none}
				.tb-hero-repeater__item.is-open .tb-hero-repeater__body{display:block}
				.tb-hero-repeater__body label{display:block;margin:0 0 4px;font-weight:600}
				.tb-hero-repeater__body input[type=text],.tb-hero-repeater__body input[type=url],.tb-hero-repeater__body textarea{width:100%;margin-bottom:10px}
				.tb-hero-repeater__body textarea{min-height:70px}
				.tb-hero-repeater__img{display:flex;align-items:center;gap:8px;margin-bottom:10px}
				.tb-hero-repeater__img img{width:64px;height:42px;object-fit:cover;border-radius:4px;background:#f0f0f1}
				.tb-hero-repeater__remove{color:#b32d2e!important}
			</style>
			<?php
		}
	}
}

/**
 * Supply Customizer Hero Slides when Hero Source is set to "customizer".
 *
 * @param array $slides Slides from theme (posts).
 * @return array
 */
function gradientthemes_fpe_filter_hero_slides( $slides ) {
	if ( 'customizer' !== get_theme_mod( 'tb_hs_hero_source', 'customizer' ) ) {
		return $slides;
	}
	$shop_url   = class_exists( 'WooCommerce' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	$raw_slides = get_theme_mod( 'tb_hs_hero_slides', gradientthemes_fpe_hero_default_slides_json() );
	$custom     = array();
	foreach ( gradientthemes_fpe_hero_decode_slides( $raw_slides ) as $slide ) {
		if ( $slide['image_id'] || '' !== $slide['title'] ) {
			if ( '' !== $slide['btn_text'] && '' === $slide['btn_url'] ) {
				$slide['btn_url'] = $shop_url;
			}
			$custom[] = $slide;
		}
	}
	return $custom;
}
add_filter( 'horizon_store_hero_slides', 'gradientthemes_fpe_filter_hero_slides', 10 );
add_filter( 'terra_botanica_hero_slides', 'gradientthemes_fpe_filter_hero_slides', 10 );

if ( ! defined( 'GRADIENTTHEMES_FPE_BANNER_MAX' ) ) {
	define( 'GRADIENTTHEMES_FPE_BANNER_MAX', 4 );
}

/**
 * Get a Banner 1 or Banner 2 scalar setting (enable / height) with its default.
 *
 * @param string $key Setting key without "tb_hs_" prefix.
 * @return mixed
 */
function gradientthemes_fpe_banner_setting( $key ) {
	$defaults = array(
		'banner1_enable' => true,
		'banner1_height' => 360,
		'banner2_enable' => true,
		'banner2_height' => 360,
	);
	return get_theme_mod( 'tb_hs_' . $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
}

/**
 * Default Banner items for banner1 or banner2 (migrates any legacy flat theme mods).
 *
 * @param string $b 'banner1' or 'banner2'.
 * @return array
 */
function gradientthemes_fpe_banner_default_items( $b ) {
	$legacy = array();
	for ( $i = 1; $i <= GRADIENTTHEMES_FPE_BANNER_MAX; $i++ ) {
		$img  = absint( get_theme_mod( "tb_hs_{$b}_{$i}_image", 0 ) );
		$text = (string) get_theme_mod( "tb_hs_{$b}_{$i}_link_text", '' );
		$url  = (string) get_theme_mod( "tb_hs_{$b}_{$i}_link_url", '' );
		if ( $img ) {
			$legacy[] = array(
				'image'     => $img,
				'link_text' => '' !== $text ? $text : __( 'Shop Now', 'gradientthemes-frontpage-elements' ),
				'link_url'  => $url,
			);
		}
	}
	return $legacy;
}

/**
 * Decode and sanitize Banner repeater items.
 *
 * @param mixed $raw JSON string or array.
 * @return array
 */
function gradientthemes_fpe_banner_decode_items( $raw ) {
	$data = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	if ( ! is_array( $data ) ) {
		return array();
	}
	$out = array();
	foreach ( $data as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$out[] = array(
			'image'     => isset( $row['image'] ) ? absint( $row['image'] ) : 0,
			'link_text' => isset( $row['link_text'] ) ? sanitize_text_field( $row['link_text'] ) : '',
			'link_url'  => isset( $row['link_url'] ) ? esc_url_raw( $row['link_url'] ) : '',
		);
		if ( count( $out ) >= GRADIENTTHEMES_FPE_BANNER_MAX ) {
			break;
		}
	}
	return $out;
}

/**
 * Sanitize callback for Banner repeater JSON.
 *
 * @param mixed $value Raw JSON.
 * @return string
 */
function gradientthemes_fpe_banner_sanitize_items( $value ) {
	return wp_json_encode( gradientthemes_fpe_banner_decode_items( $value ) );
}

/**
 * Default Banner repeater JSON string.
 *
 * @param string $b 'banner1' or 'banner2'.
 * @return string
 */
function gradientthemes_fpe_banner_default_items_json( $b ) {
	return gradientthemes_fpe_banner_sanitize_items( gradientthemes_fpe_banner_default_items( $b ) );
}

/**
 * Get visible banners (those with an image) for banner1 or banner2.
 *
 * @param string $b 'banner1' or 'banner2'.
 * @return array
 */
function gradientthemes_fpe_banner_items( $b ) {
	$raw   = get_theme_mod( "tb_hs_{$b}_items", gradientthemes_fpe_banner_default_items_json( $b ) );
	$items = gradientthemes_fpe_banner_decode_items( $raw );
	return array_values(
		array_filter(
			$items,
			function ( $it ) {
				return ! empty( $it['image'] );
			}
		)
	);
}

/**
 * Define the Banner repeater Customizer control.
 */
function gradientthemes_fpe_banner_define_repeater_control() {
	if ( class_exists( 'Gradientthemes_FPE_Banner_Repeater_Control' ) ) {
		return;
	}

	/**
	 * Banner repeater control.
	 */
	class Gradientthemes_FPE_Banner_Repeater_Control extends WP_Customize_Control { // phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound

		/**
		 * Control type.
		 *
		 * @var string
		 */
		public $type = 'tb_banner_repeater';

		/**
		 * Enqueue media & repeater script.
		 */
		public function enqueue() {
			wp_enqueue_media();
			$js     = GRADIENTTHEMES_FPE_DIR . 'assets/js/customizer-banner-repeater.js';
			$is_woo = class_exists( 'WooCommerce' );
			wp_enqueue_script(
				'gradientthemes-frontpage-elements-banner-repeater',
				GRADIENTTHEMES_FPE_URI . 'assets/js/customizer-banner-repeater.js',
				array( 'customize-controls', 'media-views' ),
				file_exists( $js ) ? filemtime( $js ) : GRADIENTTHEMES_FPE_VERSION,
				true
			);
			wp_localize_script(
				'gradientthemes-frontpage-elements-banner-repeater',
				'tbBannerRepeater',
				array(
					'max'  => GRADIENTTHEMES_FPE_BANNER_MAX,
					'l10n' => array(
						'image'           => __( 'Banner Image', 'gradientthemes-frontpage-elements' ),
						'select'          => __( 'Select image', 'gradientthemes-frontpage-elements' ),
						'change'          => __( 'Change', 'gradientthemes-frontpage-elements' ),
						'removeImg'       => __( 'Remove image', 'gradientthemes-frontpage-elements' ),
						'linkText'        => __( 'Link Text', 'gradientthemes-frontpage-elements' ),
						'linkUrl'         => $is_woo ? __( 'Link URL (blank = Shop)', 'gradientthemes-frontpage-elements' ) : __( 'Link URL (blank = Home)', 'gradientthemes-frontpage-elements' ),
						'defaultLinkText' => __( 'Shop Now', 'gradientthemes-frontpage-elements' ),
						'remove'          => __( 'Remove', 'gradientthemes-frontpage-elements' ),
						'up'              => __( 'Move up', 'gradientthemes-frontpage-elements' ),
						'down'            => __( 'Move down', 'gradientthemes-frontpage-elements' ),
						'bannerPrefix'    => __( 'Banner', 'gradientthemes-frontpage-elements' ),
						'max'             => __( 'Maximum number of banners reached.', 'gradientthemes-frontpage-elements' ),
					),
				)
			);
		}

		/**
		 * Render control HTML.
		 */
		public function render_content() {
			?>
			<?php if ( $this->label ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<div class="tb-banner-repeater">
				<input type="hidden" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
				<div class="tb-banner-repeater__list"></div>
				<button type="button" class="button tb-banner-repeater__add"><?php echo esc_html__( '+ Add Banner', 'gradientthemes-frontpage-elements' ); ?></button>
			</div>
			<style>
				.tb-banner-repeater__item{border:1px solid #dcdcde;background:#fff;margin:0 0 8px;border-radius:4px}
				.tb-banner-repeater__head{display:flex;align-items:center;gap:6px;padding:8px 10px;cursor:pointer;background:#f6f7f7;border-radius:4px}
				.tb-banner-repeater__thumb{width:28px;height:28px;object-fit:cover;border-radius:3px;flex:0 0 28px}
				.tb-banner-repeater__title{flex:1;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
				.tb-banner-repeater__head .button-link{padding:0 4px;text-decoration:none}
				.tb-banner-repeater__body{padding:10px;display:none}
				.tb-banner-repeater__item.is-open .tb-banner-repeater__body{display:block}
				.tb-banner-repeater__body label{display:block;margin:0 0 4px;font-weight:600}
				.tb-banner-repeater__body input[type=text],.tb-banner-repeater__body input[type=url]{width:100%;margin-bottom:10px}
				.tb-banner-repeater__img{display:flex;align-items:center;gap:8px;margin-bottom:10px}
				.tb-banner-repeater__img img{width:64px;height:42px;object-fit:cover;border-radius:4px;background:#f0f0f1}
				.tb-banner-repeater__remove{color:#b32d2e!important}
			</style>
			<?php
		}
	}
}

/**
 * Register Hero Customizer Slides repeater & Banner 1 / Banner 2 sections.
 *
 * @param WP_Customize_Manager $wpc Customizer manager.
 */
function gradientthemes_fpe_hero_banners_customize_register( $wpc ) {
	$is_woo = class_exists( 'WooCommerce' );

	// 1. Extend Hero Slider section with "Slides Source" + Hero Slides Repeater.
	if ( $wpc->get_section( 'tb_hs_hero' ) ) {
		$wpc->add_setting(
			'tb_hs_hero_source',
			array(
				'default'           => 'customizer',
				'sanitize_callback' => 'gradientthemes_fpe_sanitize_select',
				'transport'         => 'refresh',
			)
		);
		$wpc->add_control(
			'tb_hs_hero_source',
			array(
				'type'     => 'radio',
				'section'  => 'tb_hs_hero',
				'priority' => 2,
				'label'    => __( 'Slides Source', 'gradientthemes-frontpage-elements' ),
				'choices'  => array(
					'customizer' => __( 'Customizer slides (below)', 'gradientthemes-frontpage-elements' ),
					'category'   => __( 'Posts from a category', 'gradientthemes-frontpage-elements' ),
				),
			)
		);

		$is_category = function () {
			return 'category' === get_theme_mod( 'tb_hs_hero_source', 'customizer' );
		};
		$is_customizer = function () {
			return 'customizer' === get_theme_mod( 'tb_hs_hero_source', 'customizer' );
		};

		// Toggle the theme's Post Category & Post Count controls when "customizer" source is active.
		foreach ( array( 'tb_hs_hero_category', 'tb_hs_hero_post_count' ) as $ctrl_id ) {
			$ctrl = $wpc->get_control( $ctrl_id );
			if ( $ctrl ) {
				$ctrl->active_callback = $is_category;
			}
		}

		gradientthemes_fpe_hero_define_repeater_control();
		$wpc->add_setting(
			'tb_hs_hero_slides',
			array(
				'default'           => gradientthemes_fpe_hero_default_slides_json(),
				'sanitize_callback' => 'gradientthemes_fpe_hero_sanitize_slides',
				'transport'         => 'refresh',
			)
		);
		$wpc->add_control(
			new Gradientthemes_FPE_Hero_Repeater_Control(
				$wpc,
				'tb_hs_hero_slides',
				array(
					'section'         => 'tb_hs_hero',
					'priority'        => 5,
					'label'           => __( 'Slides', 'gradientthemes-frontpage-elements' ),
					/* translators: %d: max slides */
					'description'     => sprintf( __( 'Up to %d slides. Click a slide to edit; use the arrows to reorder.', 'gradientthemes-frontpage-elements' ), GRADIENTTHEMES_FPE_HERO_MAX ),
					'active_callback' => $is_customizer,
				)
			)
		);
	}

	// 2. Register Banner 1 & Banner 2 sections (with repeater control).
	gradientthemes_fpe_banner_define_repeater_control();

	foreach ( array(
		'banner1' => array( __( 'Banner 1', 'gradientthemes-frontpage-elements' ), 60 ),
		'banner2' => array( __( 'Banner 2', 'gradientthemes-frontpage-elements' ), 85 ),
	) as $b => $bdef ) {
		$s = 'tb_hs_' . $b;
		$wpc->add_section(
			$s,
			array(
				'title'       => esc_html( $bdef[0] ),
				'description' => esc_html__( 'Banners with an image are shown; the layout adapts to how many are set (1–4).', 'gradientthemes-frontpage-elements' ),
				'panel'       => 'tb_home_sections',
				'priority'    => $bdef[1],
			)
		);

		$wpc->add_setting(
			"tb_hs_{$b}_height",
			array(
				'default'           => 360,
				'sanitize_callback' => 'absint',
				'transport'         => 'refresh',
			)
		);
		$wpc->add_control(
			"tb_hs_{$b}_height",
			array(
				'type'        => 'number',
				'section'     => $s,
				'label'       => __( 'Banner Height (px)', 'gradientthemes-frontpage-elements' ),
				'input_attrs' => array( 'min' => 200, 'max' => 700, 'step' => 10 ),
			)
		);

		$wpc->add_setting(
			"tb_hs_{$b}_items",
			array(
				'default'           => gradientthemes_fpe_banner_default_items_json( $b ),
				'sanitize_callback' => 'gradientthemes_fpe_banner_sanitize_items',
				'transport'         => 'refresh',
			)
		);
		$wpc->add_control(
			new Gradientthemes_FPE_Banner_Repeater_Control(
				$wpc,
				"tb_hs_{$b}_items",
				array(
					'section'     => $s,
					'label'       => __( 'Banners', 'gradientthemes-frontpage-elements' ),
					/* translators: %d: max banners */
					'description' => sprintf( __( 'Up to %d banners. Click a banner to edit; use the arrows to reorder.', 'gradientthemes-frontpage-elements' ), GRADIENTTHEMES_FPE_BANNER_MAX ),
				)
			)
		);

		if ( isset( $wpc->selective_refresh ) ) {
			$wpc->selective_refresh->add_partial(
				'tb_home_' . $b,
				array(
					'selector'            => '.tb-' . $b,
					'settings'            => array( "tb_hs_{$b}_height" ),
					'container_inclusive' => false,
					'fallback_refresh'    => true,
				)
			);
		}
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_hero_banners_customize_register', 25 );
