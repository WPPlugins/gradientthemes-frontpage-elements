<?php
/**
 * Gradient Front Page Elements - Home section: Questions & Answers (FAQ).
 * Customizer controls (Home Sections panel, above Contact), assets and FAQPage schema.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Number of pre-filled default FAQ items.
 */
if ( ! defined( 'GRADIENTTHEMES_FPE_FAQ_MAX' ) ) {
	define( 'GRADIENTTHEMES_FPE_FAQ_MAX', 4 );
}

/**
 * Defaults for every FAQ setting (stored as "tb_hs_faq_{key}").
 *
 * @return array
 */
function gradientthemes_fpe_faq_defaults() {
	static $defaults = null;
	if ( null !== $defaults ) {
		return $defaults;
	}

	$defaults = array(
		'enable'         => true,
		'title'          => __( 'Frequently Asked Questions', 'gradientthemes-frontpage-elements' ),
		'subtitle'       => __( 'Everything you need to know about our plants, shipping and care. Can\'t find an answer? We are happy to help.', 'gradientthemes-frontpage-elements' ),
		'layout'         => 'two-col',
		'image'          => 0,
		'open_first'     => true,
		'multiple'       => false,
		'icon'           => 'plus',
		'btn_enable'     => true,
		'btn_text'       => __( 'Contact us', 'gradientthemes-frontpage-elements' ),
		'btn_link'       => '#contact',
		'bg_color'       => '',
		'q_color'        => '',
		'a_color'        => '',
		'border_color'   => '',
		'accent_color'   => '',
		'padding_top'    => 36,
		'padding_bottom' => 36,

		'q1' => __( 'How long does shipping take?', 'gradientthemes-frontpage-elements' ),
		'a1' => __( 'Most orders are packed within 1–2 business days and arrive in <strong>3–5 business days</strong>. Plants are shipped early in the week so they never sit in a warehouse over the weekend.', 'gradientthemes-frontpage-elements' ),
		'q2' => __( 'What if my plant arrives damaged?', 'gradientthemes-frontpage-elements' ),
		'a2' => __( 'Every plant is covered by our 30-day happy-plant guarantee. Send us a photo within 7 days of delivery and we will replace it or issue a full refund.', 'gradientthemes-frontpage-elements' ),
		'q3' => __( 'Is your packaging eco-friendly?', 'gradientthemes-frontpage-elements' ),
		'a3' => __( 'Yes. We use recycled cardboard, paper tape and compostable fillers. No single-use plastic ever goes into a Horizon Store box.', 'gradientthemes-frontpage-elements' ),
		'q4' => __( 'How do I care for my new plant?', 'gradientthemes-frontpage-elements' ),
		'a4' => __( 'Each order includes a printed care card with light, watering and feeding tips. You can also browse our <a href="/blog">plant care guides</a> or contact our team any time.', 'gradientthemes-frontpage-elements' ),
	);

	return $defaults;
}

/**
 * Get an FAQ theme mod with its default.
 *
 * @param string $key Key without the "tb_hs_faq_" prefix.
 * @return mixed
 */
function gradientthemes_fpe_faq( $key ) {
	$defaults = gradientthemes_fpe_faq_defaults();
	return get_theme_mod( 'tb_hs_faq_' . $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
}

/**
 * FAQ items with a question and an answer.
 *
 * @return array List of array( 'q' => string, 'a' => string ).
 */
function gradientthemes_fpe_faq_items() {
	$raw   = get_theme_mod( 'tb_hs_faq_items', gradientthemes_fpe_faq_default_items_json() );
	$items = array();
	foreach ( gradientthemes_fpe_faq_decode_items( $raw ) as $item ) {
		if ( '' !== $item['q'] && '' !== $item['a'] ) {
			$items[] = $item;
		}
	}
	return $items;
}

/**
 * Default repeater value (JSON). Uses the pre-filled default questions.
 *
 * @return string
 */
function gradientthemes_fpe_faq_default_items_json() {
	$defaults = gradientthemes_fpe_faq_defaults();
	$items    = array();
	for ( $i = 1; $i <= GRADIENTTHEMES_FPE_FAQ_MAX; $i++ ) {
		if ( ! empty( $defaults[ 'q' . $i ] ) ) {
			$items[] = array(
				'q' => $defaults[ 'q' . $i ],
				'a' => $defaults[ 'a' . $i ],
			);
		}
	}
	return wp_json_encode( $items );
}

/**
 * Decode + sanitize repeater JSON into a list of items.
 *
 * @param mixed $raw JSON string or array.
 * @return array List of array( 'q' => string, 'a' => string ).
 */
function gradientthemes_fpe_faq_decode_items( $raw ) {
	$data = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	if ( ! is_array( $data ) ) {
		return array();
	}
	$items = array();
	foreach ( $data as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$items[] = array(
			'q' => trim( sanitize_text_field( isset( $row['q'] ) ? $row['q'] : '' ) ),
			'a' => trim( wp_kses_post( isset( $row['a'] ) ? $row['a'] : '' ) ),
		);
	}
	return $items;
}

/**
 * Sanitize the repeater setting.
 *
 * @param mixed $value Raw JSON.
 * @return string
 */
function gradientthemes_fpe_faq_sanitize_items( $value ) {
	return wp_json_encode( gradientthemes_fpe_faq_decode_items( $value ) );
}

/**
 * Define the repeater control class (WP_Customize_Control is only loaded in the Customizer).
 */
function gradientthemes_fpe_faq_define_repeater_control() {
	if ( class_exists( 'Gradientthemes_FPE_FAQ_Repeater_Control' ) ) {
		return;
	}

	/**
	 * Question / answer repeater control.
	 */
	class Gradientthemes_FPE_FAQ_Repeater_Control extends WP_Customize_Control { // phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound

		/**
		 * Control type.
		 *
		 * @var string
		 */
		public $type = 'tb_faq_repeater';

		/**
		 * Assets.
		 */
		public function enqueue() {
			wp_enqueue_script(
				'gradientthemes-frontpage-elements-faq-repeater',
				GRADIENTTHEMES_FPE_URI . 'assets/js/customizer-faq-repeater.js',
				array( 'customize-controls' ),
				filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/js/customizer-faq-repeater.js' ),
				true
			);
			wp_localize_script(
				'gradientthemes-frontpage-elements-faq-repeater',
				'tbFaqRepeater',
				array(
					'question' => __( 'Question', 'gradientthemes-frontpage-elements' ),
					'answer'   => __( 'Answer', 'gradientthemes-frontpage-elements' ),
					'item'     => __( 'Item', 'gradientthemes-frontpage-elements' ),
					'remove'   => __( 'Remove', 'gradientthemes-frontpage-elements' ),
					'up'       => __( 'Move up', 'gradientthemes-frontpage-elements' ),
					'down'     => __( 'Move down', 'gradientthemes-frontpage-elements' ),
					'untitled' => __( '(new question)', 'gradientthemes-frontpage-elements' ),
				)
			);
		}

		/**
		 * Markup.
		 */
		public function render_content() {
			?>
			<?php if ( $this->label ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<div class="tb-faq-repeater">
				<input type="hidden" class="tb-faq-repeater__value" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
				<div class="tb-faq-repeater__list"></div>
				<button type="button" class="button tb-faq-repeater__add"><?php echo esc_html__( '+ Add Question', 'gradientthemes-frontpage-elements' ); ?></button>
			</div>
			<style>
				.tb-faq-repeater__item{border:1px solid #dcdcde;background:#fff;margin:0 0 8px;border-radius:4px}
				.tb-faq-repeater__head{display:flex;align-items:center;gap:4px;padding:8px 10px;cursor:pointer;background:#f6f7f7;border-radius:4px}
				.tb-faq-repeater__title{flex:1;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
				.tb-faq-repeater__head .button-link{padding:0 4px;text-decoration:none}
				.tb-faq-repeater__body{padding:10px;display:none}
				.tb-faq-repeater__item.is-open .tb-faq-repeater__body{display:block}
				.tb-faq-repeater__body label{display:block;margin:0 0 4px;font-weight:600}
				.tb-faq-repeater__body input,.tb-faq-repeater__body textarea{width:100%;margin-bottom:10px}
				.tb-faq-repeater__body textarea{min-height:90px}
				.tb-faq-repeater__remove{color:#b32d2e!important}
			</style>
			<?php
		}
	}
}

/**
 * Sanitize padding (0-150).
 *
 * @param mixed $value Value.
 * @return int
 */
function gradientthemes_fpe_faq_sanitize_padding( $value ) {
	return max( 0, min( 150, absint( $value ) ) );
}

/**
 * Sanitize the button link (URL or in-page anchor).
 *
 * @param string $value Value.
 * @return string
 */
function gradientthemes_fpe_faq_sanitize_link( $value ) {
	$value = trim( (string) $value );
	if ( '' !== $value && '#' === $value[0] ) {
		return '#' . sanitize_title( substr( $value, 1 ) );
	}
	return esc_url_raw( $value );
}

/**
 * Register the FAQ section in the Home Sections panel.
 *
 * @param WP_Customize_Manager $wpc Customizer.
 */
function gradientthemes_fpe_faq_customize_register( $wpc ) {
	$s        = 'tb_hs_faq';
	$defaults = gradientthemes_fpe_faq_defaults();

	$wpc->add_section(
		$s,
		array(
			'title'    => esc_html__( 'Questions & Answers (FAQ)', 'gradientthemes-frontpage-elements' ),
			'panel'    => 'tb_home_sections',
			'priority' => 105, // Between Blog (100) and Contact (110).
		)
	);

	$is_image_layout = function () {
		return 'image' === gradientthemes_fpe_faq( 'layout' );
	};
	$btn_on = function () {
		return (bool) gradientthemes_fpe_faq( 'btn_enable' );
	};

	// Helper: setting + control.
	$add = function ( $key, $sanitize, $control ) use ( $wpc, $s, $defaults ) {
		$id = 'tb_hs_faq_' . $key;
		$wpc->add_setting(
			$id,
			array(
				'default'           => isset( $defaults[ $key ] ) ? $defaults[ $key ] : '',
				'sanitize_callback' => $sanitize,
				'transport'         => 'refresh',
			)
		);
		if ( is_object( $control ) ) {
			$wpc->add_control( $control );
			return;
		}
		$control['section'] = $s;
		$wpc->add_control( $id, $control );
	};

	$add( 'title', 'sanitize_text_field', array( 'type' => 'text', 'label' => __( 'Section Title', 'gradientthemes-frontpage-elements' ) ) );
	$add( 'subtitle', 'sanitize_text_field', array( 'type' => 'text', 'label' => __( 'Section Subtitle', 'gradientthemes-frontpage-elements' ) ) );
	$add(
		'layout',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'    => 'select',
			'label'   => __( 'Layout', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'single'  => __( 'Accordion – single column', 'gradientthemes-frontpage-elements' ),
				'two-col' => __( 'Accordion – two columns', 'gradientthemes-frontpage-elements' ),
				'image'   => __( 'Image left + accordion right', 'gradientthemes-frontpage-elements' ),
			),
		)
	);
	$wpc->add_setting(
		'tb_hs_faq_image',
		array(
			'default'           => isset( $defaults['image'] ) ? $defaults['image'] : 0,
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		)
	);
	$wpc->add_control(
		new WP_Customize_Media_Control(
			$wpc,
			'tb_hs_faq_image',
			array(
				'section'         => $s,
				'label'           => __( 'Side Image', 'gradientthemes-frontpage-elements' ),
				'description'     => __( 'Used only with the "Image left + accordion right" layout.', 'gradientthemes-frontpage-elements' ),
				'mime_type'       => 'image',
				'active_callback' => $is_image_layout,
			)
		)
	);
	$add( 'open_first', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Open first item by default', 'gradientthemes-frontpage-elements' ) ) );
	$add( 'multiple', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Allow multiple items open at once', 'gradientthemes-frontpage-elements' ) ) );
	$add(
		'icon',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'    => 'select',
			'label'   => __( 'Icon Style', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'plus'    => __( 'Plus / Minus', 'gradientthemes-frontpage-elements' ),
				'chevron' => __( 'Chevron', 'gradientthemes-frontpage-elements' ),
				'arrow'   => __( 'Arrow', 'gradientthemes-frontpage-elements' ),
			),
		)
	);

	// Questions repeater (single JSON setting, unlimited items).
	gradientthemes_fpe_faq_define_repeater_control();
	$wpc->add_setting(
		'tb_hs_faq_items',
		array(
			'default'           => gradientthemes_fpe_faq_default_items_json(),
			'sanitize_callback' => 'gradientthemes_fpe_faq_sanitize_items',
			'transport'         => 'refresh',
		)
	);
	$wpc->add_control(
		new Gradientthemes_FPE_FAQ_Repeater_Control(
			$wpc,
			'tb_hs_faq_items',
			array(
				'section'     => $s,
				'label'       => __( 'Questions & Answers', 'gradientthemes-frontpage-elements' ),
				'description' => __( 'Answers allow basic HTML. Use the arrows to reorder.', 'gradientthemes-frontpage-elements' ),
			)
		)
	);

	// Button.
	$add( 'btn_enable', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Show Button Below the List', 'gradientthemes-frontpage-elements' ) ) );
	$add( 'btn_text', 'sanitize_text_field', array( 'type' => 'text', 'label' => __( 'Button Text', 'gradientthemes-frontpage-elements' ), 'active_callback' => $btn_on ) );
	$add( 'btn_link', 'gradientthemes_fpe_faq_sanitize_link', array( 'type' => 'text', 'label' => __( 'Button Link', 'gradientthemes-frontpage-elements' ), 'description' => __( 'Full URL or an anchor such as #contact.', 'gradientthemes-frontpage-elements' ), 'active_callback' => $btn_on ) );

	// Colors (blank = theme default).
	$colors = array(
		'bg_color'     => __( 'Section Background', 'gradientthemes-frontpage-elements' ),
		'q_color'      => __( 'Question Text', 'gradientthemes-frontpage-elements' ),
		'a_color'      => __( 'Answer Text', 'gradientthemes-frontpage-elements' ),
		'border_color' => __( 'Border', 'gradientthemes-frontpage-elements' ),
		'accent_color' => __( 'Active Accent', 'gradientthemes-frontpage-elements' ),
	);
	foreach ( $colors as $key => $label ) {
		$id = 'tb_hs_faq_' . $key;
		$wpc->add_setting(
			$id,
			array(
				'default'           => isset( $defaults[ $key ] ) ? $defaults[ $key ] : '',
				'sanitize_callback' => 'sanitize_hex_color',
				'transport'         => 'refresh',
			)
		);
		$wpc->add_control(
			new WP_Customize_Color_Control(
				$wpc,
				$id,
				array(
					'section'     => $s,
					'label'       => $label,
					'description' => 'bg_color' === $key ? __( 'Leave colors empty to use the theme defaults.', 'gradientthemes-frontpage-elements' ) : '',
				)
			)
		);
	}

	// Spacing.
	foreach ( array(
		'padding_top'    => __( 'Padding Top (px)', 'gradientthemes-frontpage-elements' ),
		'padding_bottom' => __( 'Padding Bottom (px)', 'gradientthemes-frontpage-elements' ),
	) as $key => $label ) {
		$add(
			$key,
			'gradientthemes_fpe_faq_sanitize_padding',
			array(
				'type'        => 'range',
				'label'       => $label,
				'input_attrs' => array(
					'min'  => 0,
					'max'  => 150,
					'step' => 1,
				),
			)
		);
	}

	// Pencil shortcut in the preview.
	if ( isset( $wpc->selective_refresh ) ) {
		$wpc->selective_refresh->add_partial(
			'tb_home_faq',
			array(
				'selector'            => '.tb-home-faq .tb-section__heading, .tb-home-faq:not(:has(.tb-section__heading))',
				'settings'            => array( 'tb_hs_faq_title' ),
				'container_inclusive' => false,
				'fallback_refresh'    => true,
			)
		);
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_faq_customize_register', 25 );

/**
 * Enqueue FAQ assets on the front page only (when enabled).
 */
function gradientthemes_fpe_faq_assets() {
	if ( ! gradientthemes_fpe_is_home_sections_page() || ( ! gradientthemes_fpe_is_section_enabled( 'faq' ) && ! is_customize_preview() ) ) {
		return;
	}
	wp_enqueue_style(
		'gradientthemes-frontpage-elements-home-faq',
		GRADIENTTHEMES_FPE_URI . 'assets/css/home-faq.css',
		gradientthemes_fpe_style_deps(),
		filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/css/home-faq.css' )
	);
	wp_enqueue_script(
		'gradientthemes-frontpage-elements-home-faq',
		GRADIENTTHEMES_FPE_URI . 'assets/js/home-faq.js',
		array(),
		filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/js/home-faq.js' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'gradientthemes_fpe_faq_assets', 26 );

/**
 * Output FAQPage JSON-LD.
 *
 * @param array $items FAQ items.
 */
function gradientthemes_fpe_faq_schema( $items ) {
	if ( empty( $items ) ) {
		return;
	}
	$entities = array();
	foreach ( $items as $item ) {
		$entities[] = array(
			'@type'          => 'Question',
			'name'           => wp_strip_all_tags( $item['q'] ),
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => wp_kses_post( $item['a'] ),
			),
		);
	}
	$data = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $entities,
	);
	wp_print_inline_script_tag(
		wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ),
		array( 'type' => 'application/ld+json' )
	);
}
