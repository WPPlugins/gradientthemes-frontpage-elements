<?php
/**
 * Gradient Front Page Elements - Home section: Our Team.
 * Customizer controls (Home Sections panel, above Blog), JSON members repeater,
 * selective refresh, assets and front-end renderer.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GRADIENTTHEMES_FPE_TEAM_MAX' ) ) {
	define( 'GRADIENTTHEMES_FPE_TEAM_MAX', 12 );
}

/**
 * Social networks supported per member.
 *
 * @return array key => label
 */
function gradientthemes_fpe_team_networks() {
	return array(
		'facebook'  => __( 'Facebook', 'gradientthemes-frontpage-elements' ),
		'instagram' => __( 'Instagram', 'gradientthemes-frontpage-elements' ),
		'twitter'   => __( 'X / Twitter', 'gradientthemes-frontpage-elements' ),
		'linkedin'  => __( 'LinkedIn', 'gradientthemes-frontpage-elements' ),
		'whatsapp'  => __( 'WhatsApp', 'gradientthemes-frontpage-elements' ),
	);
}

/**
 * Defaults (stored as "tb_hs_team_{key}").
 *
 * @return array
 */
function gradientthemes_fpe_team_defaults() {
	static $d = null;
	if ( null !== $d ) {
		return $d;
	}
	$d = array(
		'enable'         => true,
		'title'          => __( 'Meet the People Behind the Store', 'gradientthemes-frontpage-elements' ),
		'subtitle'       => __( 'A dedicated team of buyers, stylists, and support specialists who curate and pack every order with care.', 'gradientthemes-frontpage-elements' ),
		'layout'         => 'grid',
		'columns'        => '4',
		'shape'          => 'rounded',
		'hover'          => 'zoom',
		'show_social'    => true,
		'show_bio'       => true,
		'bg_color'       => '',
		'name_color'     => '',
		'role_color'     => '',
		'bio_color'      => '',
		'icon_color'     => '',
		'icon_hover'     => '',
		'card_bg'        => '',
		'card_border'    => '',
		'padding_top'    => 36,
		'padding_bottom' => 36,
		'autoplay'       => true,
		'speed'          => 5000,
		'arrows'         => true,
		'dots'           => true,
	);
	return $d;
}

/**
 * Default members (pre-filled content).
 *
 * @return array
 */
function gradientthemes_fpe_team_default_members() {
	return array(
		array(
			'name'      => 'Maya Green',
			'role'      => __( 'Founder & Head of Merchandising', 'gradientthemes-frontpage-elements' ),
			'bio'       => __( 'Maya oversees our product collections and works directly with makers to ensure every item meets our quality standards.', 'gradientthemes-frontpage-elements' ),
			'email'     => '',
			'instagram' => 'https://instagram.com/',
			'linkedin'  => 'https://linkedin.com/',
		),
		array(
			'name'      => 'Leo Fernwood',
			'role'      => __( 'Operations & Fulfillment Lead', 'gradientthemes-frontpage-elements' ),
			'bio'       => __( 'Leo manages inventory and shipping so your orders are packed carefully and delivered right on time.', 'gradientthemes-frontpage-elements' ),
			'instagram' => 'https://instagram.com/',
			'twitter'   => 'https://x.com/',
		),
		array(
			'name'      => 'Aria Moss',
			'role'      => __( 'Creative Director', 'gradientthemes-frontpage-elements' ),
			'bio'       => __( 'Aria curates our seasonal lookbooks and photographs every new arrival so you know exactly what to expect.', 'gradientthemes-frontpage-elements' ),
			'instagram' => 'https://instagram.com/',
			'facebook'  => 'https://facebook.com/',
		),
		array(
			'name'      => 'Sam Rivers',
			'role'      => __( 'Customer Experience Lead', 'gradientthemes-frontpage-elements' ),
			'bio'       => __( 'Sam helps shoppers find the right fit, answers product questions, and makes returns and exchanges effortless.', 'gradientthemes-frontpage-elements' ),
			'linkedin'  => 'https://linkedin.com/',
			'whatsapp'  => 'https://wa.me/',
		),
	);
}

/**
 * Get a team theme mod with its default.
 *
 * @param string $key Key without prefix.
 * @return mixed
 */
function gradientthemes_fpe_team( $key ) {
	$d = gradientthemes_fpe_team_defaults();
	return get_theme_mod( 'tb_hs_team_' . $key, isset( $d[ $key ] ) ? $d[ $key ] : '' );
}

/**
 * Sanitize the members array (every field).
 *
 * @param mixed $raw JSON string or array.
 * @return array
 */
function gradientthemes_fpe_team_decode_members( $raw ) {
	$data = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	if ( ! is_array( $data ) ) {
		return array();
	}
	$out = array();
	foreach ( $data as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$m = array(
			'photo'   => isset( $row['photo'] ) ? absint( $row['photo'] ) : 0,
			'name'    => isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '',
			'role'    => isset( $row['role'] ) ? sanitize_text_field( $row['role'] ) : '',
			'bio'     => isset( $row['bio'] ) ? wp_kses_post( $row['bio'] ) : '',
			'email'   => isset( $row['email'] ) ? sanitize_email( $row['email'] ) : '',
			'profile' => isset( $row['profile'] ) ? esc_url_raw( $row['profile'] ) : '',
			'visible' => ! isset( $row['visible'] ) || ! empty( $row['visible'] ),
		);
		foreach ( array_keys( gradientthemes_fpe_team_networks() ) as $net ) {
			$m[ $net ] = isset( $row[ $net ] ) ? esc_url_raw( $row[ $net ] ) : '';
		}
		$out[] = $m;
		if ( count( $out ) >= GRADIENTTHEMES_FPE_TEAM_MAX ) {
			break;
		}
	}
	return $out;
}

/**
 * Sanitize callback for the repeater setting.
 *
 * @param mixed $value Raw.
 * @return string JSON.
 */
function gradientthemes_fpe_team_sanitize_members( $value ) {
	return wp_json_encode( gradientthemes_fpe_team_decode_members( $value ) );
}

/**
 * Default repeater value (JSON).
 *
 * @return string
 */
function gradientthemes_fpe_team_default_members_json() {
	return gradientthemes_fpe_team_sanitize_members( gradientthemes_fpe_team_default_members() );
}

/**
 * Visible members with at least a name.
 *
 * @return array
 */
function gradientthemes_fpe_team_members() {
	$members = gradientthemes_fpe_team_decode_members( get_theme_mod( 'tb_hs_team_members', gradientthemes_fpe_team_default_members_json() ) );
	return array_values(
		array_filter(
			$members,
			function ( $m ) {
				return $m['visible'] && '' !== $m['name'];
			}
		)
	);
}

/**
 * Range sanitize 0-150.
 *
 * @param mixed $v Value.
 * @return int
 */
function gradientthemes_fpe_team_sanitize_padding( $v ) {
	return max( 0, min( 150, absint( $v ) ) );
}

/**
 * Slider speed sanitize (ms, 1000-20000).
 *
 * @param mixed $v Value.
 * @return int
 */
function gradientthemes_fpe_team_sanitize_speed( $v ) {
	return max( 1000, min( 20000, absint( $v ) ) );
}

/**
 * Define the members repeater control class.
 */
function gradientthemes_fpe_team_define_control() {
	if ( class_exists( 'Gradientthemes_FPE_Team_Repeater_Control' ) ) {
		return;
	}

	/**
	 * Team members repeater control.
	 */
	class Gradientthemes_FPE_Team_Repeater_Control extends WP_Customize_Control { // phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound

		/**
		 * Type.
		 *
		 * @var string
		 */
		public $type = 'tb_team_repeater';

		/**
		 * Assets.
		 */
		public function enqueue() {
			wp_enqueue_media();
			wp_enqueue_script(
				'gradientthemes-frontpage-elements-team-repeater',
				GRADIENTTHEMES_FPE_URI . 'assets/js/customizer-team-repeater.js',
				array( 'customize-controls', 'media-views' ),
				filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/js/customizer-team-repeater.js' ),
				true
			);
			wp_localize_script(
				'gradientthemes-frontpage-elements-team-repeater',
				'tbTeamRepeater',
				array(
					'max'      => GRADIENTTHEMES_FPE_TEAM_MAX,
					'networks' => gradientthemes_fpe_team_networks(),
					'l10n'     => array(
						'photo'     => __( 'Photo', 'gradientthemes-frontpage-elements' ),
						'select'    => __( 'Select photo', 'gradientthemes-frontpage-elements' ),
						'change'    => __( 'Change', 'gradientthemes-frontpage-elements' ),
						'removeImg' => __( 'Remove photo', 'gradientthemes-frontpage-elements' ),
						'name'      => __( 'Name', 'gradientthemes-frontpage-elements' ),
						'role'      => __( 'Role / job title', 'gradientthemes-frontpage-elements' ),
						'bio'       => __( 'Short bio (basic HTML allowed)', 'gradientthemes-frontpage-elements' ),
						'email'     => __( 'Email (optional)', 'gradientthemes-frontpage-elements' ),
						'profile'   => __( 'Profile page URL (optional)', 'gradientthemes-frontpage-elements' ),
						'visible'   => __( 'Show this member', 'gradientthemes-frontpage-elements' ),
						'url'       => __( 'URL (optional)', 'gradientthemes-frontpage-elements' ),
						'remove'    => __( 'Remove', 'gradientthemes-frontpage-elements' ),
						'up'        => __( 'Move up', 'gradientthemes-frontpage-elements' ),
						'down'      => __( 'Move down', 'gradientthemes-frontpage-elements' ),
						'untitled'  => __( '(new member)', 'gradientthemes-frontpage-elements' ),
						'hidden'    => __( 'hidden', 'gradientthemes-frontpage-elements' ),
						'max'       => __( 'Maximum number of members reached.', 'gradientthemes-frontpage-elements' ),
					),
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
			<div class="tb-team-repeater">
				<input type="hidden" class="tb-team-repeater__value" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
				<div class="tb-team-repeater__list"></div>
				<button type="button" class="button tb-team-repeater__add"><?php echo esc_html__( '+ Add Member', 'gradientthemes-frontpage-elements' ); ?></button>
			</div>
			<style>
				.tb-team-repeater__item{border:1px solid #dcdcde;background:#fff;margin:0 0 8px;border-radius:4px}
				.tb-team-repeater__item.is-hidden .tb-team-repeater__title{opacity:.55}
				.tb-team-repeater__head{display:flex;align-items:center;gap:4px;padding:8px 10px;cursor:pointer;background:#f6f7f7;border-radius:4px}
				.tb-team-repeater__title{flex:1;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
				.tb-team-repeater__head .button-link{padding:0 4px;text-decoration:none}
				.tb-team-repeater__body{padding:10px;display:none}
				.tb-team-repeater__item.is-open .tb-team-repeater__body{display:block}
				.tb-team-repeater__body label{display:block;margin:0 0 4px;font-weight:600}
				.tb-team-repeater__body input[type=text],.tb-team-repeater__body input[type=url],.tb-team-repeater__body input[type=email],.tb-team-repeater__body textarea{width:100%;margin-bottom:10px}
				.tb-team-repeater__body textarea{min-height:80px}
				.tb-team-repeater__body .tb-check{display:flex;gap:6px;align-items:center;font-weight:400;margin-bottom:10px}
				.tb-team-repeater__photo{display:flex;align-items:center;gap:8px;margin-bottom:10px}
				.tb-team-repeater__photo img{width:56px;height:56px;object-fit:cover;border-radius:6px;background:#f0f0f1}
				.tb-team-repeater__remove{color:#b32d2e!important}
				.tb-team-repeater__fs{border-top:1px solid #f0f0f1;padding-top:8px;margin-top:4px}
			</style>
			<?php
		}
	}
}

/**
 * All setting IDs (for selective refresh).
 *
 * @return array
 */
function gradientthemes_fpe_team_setting_ids() {
	$ids = array( 'tb_hs_team_members' );
	foreach ( array_keys( gradientthemes_fpe_team_defaults() ) as $key ) {
		$ids[] = 'tb_hs_team_' . $key;
	}
	return $ids;
}

/**
 * Register the Team section.
 *
 * @param WP_Customize_Manager $wpc Customizer.
 */
function gradientthemes_fpe_team_customize_register( $wpc ) {
	$s        = 'tb_hs_team';
	$defaults = gradientthemes_fpe_team_defaults();

	$wpc->add_section(
		$s,
		array(
			'title'    => esc_html__( 'Our Team', 'gradientthemes-frontpage-elements' ),
			'panel'    => 'tb_home_sections',
			'priority' => 95, // Above Blog (100).
		)
	);

	$is_slider = function () {
		return 'slider' === gradientthemes_fpe_team( 'layout' );
	};

	$add = function ( $key, $sanitize, $control ) use ( $wpc, $s, $defaults ) {
		$id = 'tb_hs_team_' . $key;
		$wpc->add_setting(
			$id,
			array(
				'default'           => isset( $defaults[ $key ] ) ? $defaults[ $key ] : '',
				'sanitize_callback' => $sanitize,
				'transport'         => 'postMessage',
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
				'grid'    => __( 'Grid', 'gradientthemes-frontpage-elements' ),
				'slider'  => __( 'Slider', 'gradientthemes-frontpage-elements' ),
				'overlay' => __( 'Cards with hover overlay', 'gradientthemes-frontpage-elements' ),
			),
		)
	);
	$add(
		'columns',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'    => 'select',
			'label'   => __( 'Columns on Desktop', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'2' => '2',
				'3' => '3',
				'4' => '4',
			),
		)
	);
	$add(
		'shape',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'    => 'select',
			'label'   => __( 'Image Shape', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'square'  => __( 'Square', 'gradientthemes-frontpage-elements' ),
				'rounded' => __( 'Rounded', 'gradientthemes-frontpage-elements' ),
				'circle'  => __( 'Circle', 'gradientthemes-frontpage-elements' ),
			),
		)
	);
	$add(
		'hover',
		'gradientthemes_fpe_sanitize_select',
		array(
			'type'    => 'select',
			'label'   => __( 'Image Hover Effect', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'none'      => __( 'None', 'gradientthemes-frontpage-elements' ),
				'zoom'      => __( 'Zoom', 'gradientthemes-frontpage-elements' ),
				'grayscale' => __( 'Grayscale to color', 'gradientthemes-frontpage-elements' ),
			),
		)
	);
	$add( 'show_social', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Show Social Icons', 'gradientthemes-frontpage-elements' ) ) );
	$add( 'show_bio', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Show Short Bio', 'gradientthemes-frontpage-elements' ) ) );

	// Slider options.
	$add( 'autoplay', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Slider: Autoplay', 'gradientthemes-frontpage-elements' ), 'active_callback' => $is_slider ) );
	$add(
		'speed',
		'gradientthemes_fpe_team_sanitize_speed',
		array(
			'type'            => 'number',
			'label'           => __( 'Slider: Autoplay Speed (ms)', 'gradientthemes-frontpage-elements' ),
			'input_attrs'     => array(
				'min'  => 1000,
				'max'  => 20000,
				'step' => 500,
			),
			'active_callback' => $is_slider,
		)
	);
	$add( 'arrows', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Slider: Show Arrows', 'gradientthemes-frontpage-elements' ), 'active_callback' => $is_slider ) );
	$add( 'dots', 'gradientthemes_fpe_sanitize_checkbox', array( 'type' => 'checkbox', 'label' => __( 'Slider: Show Dots', 'gradientthemes-frontpage-elements' ), 'active_callback' => $is_slider ) );

	// Members repeater.
	gradientthemes_fpe_team_define_control();
	$wpc->add_setting(
		'tb_hs_team_members',
		array(
			'default'           => gradientthemes_fpe_team_default_members_json(),
			'sanitize_callback' => 'gradientthemes_fpe_team_sanitize_members',
			'transport'         => 'postMessage',
		)
	);
	$wpc->add_control(
		new Gradientthemes_FPE_Team_Repeater_Control(
			$wpc,
			'tb_hs_team_members',
			array(
				'section'     => $s,
				'label'       => __( 'Team Members', 'gradientthemes-frontpage-elements' ),
				/* translators: %d: max members */
				'description' => sprintf( __( 'Up to %d members. Click a member to edit; use the arrows to reorder.', 'gradientthemes-frontpage-elements' ), GRADIENTTHEMES_FPE_TEAM_MAX ),
			)
		)
	);

	// Colors.
	$colors = array(
		'bg_color'    => __( 'Section Background', 'gradientthemes-frontpage-elements' ),
		'name_color'  => __( 'Name', 'gradientthemes-frontpage-elements' ),
		'role_color'  => __( 'Role', 'gradientthemes-frontpage-elements' ),
		'bio_color'   => __( 'Bio Text', 'gradientthemes-frontpage-elements' ),
		'icon_color'  => __( 'Social Icon', 'gradientthemes-frontpage-elements' ),
		'icon_hover'  => __( 'Social Icon Hover', 'gradientthemes-frontpage-elements' ),
		'card_bg'     => __( 'Card Background', 'gradientthemes-frontpage-elements' ),
		'card_border' => __( 'Card Border', 'gradientthemes-frontpage-elements' ),
	);
	foreach ( $colors as $key => $label ) {
		$id = 'tb_hs_team_' . $key;
		$wpc->add_setting(
			$id,
			array(
				'default'           => isset( $defaults[ $key ] ) ? $defaults[ $key ] : '',
				'sanitize_callback' => 'sanitize_hex_color',
				'transport'         => 'postMessage',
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
			'gradientthemes_fpe_team_sanitize_padding',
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

	// Selective refresh for every setting.
	if ( isset( $wpc->selective_refresh ) ) {
		$wpc->selective_refresh->add_partial(
			'tb_home_team_render',
			array(
				'selector'            => '#tb-team-partial',
				'settings'            => gradientthemes_fpe_team_setting_ids(),
				'container_inclusive' => false,
				'render_callback'     => 'gradientthemes_fpe_team_render',
				'fallback_refresh'    => true,
			)
		);
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_team_customize_register', 25 );

/**
 * Front-end assets: front page only (always in the Customizer preview so toggling works).
 */
function gradientthemes_fpe_team_assets() {
	if ( ! gradientthemes_fpe_is_home_sections_page() || ( ! gradientthemes_fpe_is_section_enabled( 'team' ) && ! is_customize_preview() ) ) {
		return;
	}
	wp_enqueue_style(
		'gradientthemes-frontpage-elements-home-team',
		GRADIENTTHEMES_FPE_URI . 'assets/css/home-team.css',
		gradientthemes_fpe_style_deps(),
		filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/css/home-team.css' )
	);
	wp_enqueue_script(
		'gradientthemes-frontpage-elements-home-team',
		GRADIENTTHEMES_FPE_URI . 'assets/js/home-team.js',
		array(),
		filemtime( GRADIENTTHEMES_FPE_DIR . 'assets/js/home-team.js' ),
		true
	);
	wp_localize_script(
		'gradientthemes-frontpage-elements-home-team',
		'tbTeamParams',
		array(
			/* translators: %d: slide number */
			'goTo' => __( 'Go to slide %d', 'gradientthemes-frontpage-elements' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'gradientthemes_fpe_team_assets', 26 );

/**
 * Team social / UI icon helper.
 *
 * @param string $net Network key.
 * @return string SVG markup.
 */
function gradientthemes_fpe_team_icon( $net ) {
	return gradientthemes_fpe_icon( $net );
}

/**
 * Render the section (also the selective refresh render callback).
 */
function gradientthemes_fpe_team_render() {
	if ( gradientthemes_fpe_is_home_sections_page() && ! gradientthemes_fpe_is_section_enabled( 'team' ) ) {
		return;
	}
	$members = gradientthemes_fpe_team_members();
	if ( empty( $members ) ) {
		return;
	}
	gradientthemes_fpe_load_template( 'team-section', array( 'members' => $members ) );
}

/**
 * Social links list (only filled links are passed in).
 *
 * @param array  $links net => array( url, label ).
 * @param string $name  Member name (for aria-labels).
 */
function gradientthemes_fpe_team_social_list( $links, $name ) {
	echo '<ul class="tb-team__social">';
	foreach ( $links as $net => $link ) {
		/* translators: 1: member name, 2: network */
		$label = sprintf( __( '%1$s on %2$s (opens in a new tab)', 'gradientthemes-frontpage-elements' ), $name, $link[1] );
		printf(
			'<li><a href="%1$s" target="_blank" rel="noopener noreferrer" aria-label="%2$s">%3$s</a></li>',
			esc_url( $link[0] ),
			esc_attr( $label ),
			wp_kses( gradientthemes_fpe_team_icon( $net ), gradientthemes_fpe_svg_allowed_html() )
		);
	}
	echo '</ul>';
}
