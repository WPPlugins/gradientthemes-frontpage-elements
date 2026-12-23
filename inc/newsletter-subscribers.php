<?php
/**
 * Gradient Front Page Elements - Newsletter Subscribers table, subscription handlers, and Tools admin page.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GRADIENTTHEMES_FPE_SUBSCRIBERS_DB_VERSION' ) ) {
	define( 'GRADIENTTHEMES_FPE_SUBSCRIBERS_DB_VERSION', '2' );
}

/**
 * Subscribers table name.
 *
 * @return string
 */
function gradientthemes_fpe_subscribers_table() {
	global $wpdb;
	return $wpdb->prefix . 'horizon_store_subscribers';
}

/**
 * Allowed subscriber statuses (key => label).
 *
 * @return array<string, string>
 */
function gradientthemes_fpe_subscriber_statuses() {
	return array(
		'confirmed'    => __( 'Confirmed', 'gradientthemes-frontpage-elements' ),
		'pending'      => __( 'Pending', 'gradientthemes-frontpage-elements' ),
		'unsubscribed' => __( 'Unsubscribed', 'gradientthemes-frontpage-elements' ),
	);
}

/**
 * Known subscriber sources (key => label).
 *
 * @return array<string, string>
 */
function gradientthemes_fpe_subscriber_sources() {
	$sources = array(
		'footer'    => __( 'Footer Form', 'gradientthemes-frontpage-elements' ),
		'homepage'  => __( 'Homepage Form', 'gradientthemes-frontpage-elements' ),
		'popup'     => __( 'Popup', 'gradientthemes-frontpage-elements' ),
		'checkout'  => __( 'Checkout', 'gradientthemes-frontpage-elements' ),
		'shortcode' => __( 'Shortcode', 'gradientthemes-frontpage-elements' ),
		'manual'    => __( 'Admin', 'gradientthemes-frontpage-elements' ),
	);

	/**
	 * Filter the known newsletter subscriber source labels.
	 *
	 * @param array<string, string> $sources Source slug => label map.
	 */
	return apply_filters( 'gradientthemes_fpe_subscriber_sources', $sources );
}

/**
 * Human-readable label for a subscriber source slug.
 *
 * @param string $source Source slug.
 * @return string
 */
function gradientthemes_fpe_subscriber_source_label( $source ) {
	$source  = sanitize_key( (string) $source );
	$sources = gradientthemes_fpe_subscriber_sources();
	if ( '' === $source ) {
		return __( 'Footer Form', 'gradientthemes-frontpage-elements' );
	}
	if ( isset( $sources[ $source ] ) ) {
		return $sources[ $source ];
	}
	return ucwords( str_replace( array( '-', '_' ), ' ', $source ) );
}

/**
 * Sanitize subscriber status against the allowlist.
 *
 * @param string $status  Raw status.
 * @param string $default Fallback status.
 * @return string
 */
function gradientthemes_fpe_sanitize_subscriber_status( $status, $default = 'confirmed' ) {
	$status   = sanitize_key( (string) $status );
	$statuses = gradientthemes_fpe_subscriber_statuses();
	return array_key_exists( $status, $statuses ) ? $status : $default;
}

/**
 * Sanitize subscriber source slug.
 *
 * @param string $source  Raw source.
 * @param string $default Fallback source.
 * @return string
 */
function gradientthemes_fpe_sanitize_subscriber_source( $source, $default = 'footer' ) {
	$source = substr( sanitize_key( (string) $source ), 0, 50 );
	return '' !== $source ? $source : $default;
}

/**
 * Validate a YYYY-MM-DD date string.
 *
 * @param string $date Raw date string.
 * @return string Valid YYYY-MM-DD date or empty string.
 */
function gradientthemes_fpe_validate_date( $date ) {
	$date = sanitize_text_field( (string) $date );
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) ) {
		return '';
	}
	if ( ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
		return '';
	}
	return $date;
}

/**
 * Get the visitor's validated IP address.
 *
 * Uses REMOTE_ADDR by default to avoid spoofable proxy headers; sites behind a trusted
 * reverse proxy can opt in via the `gradientthemes_fpe_client_ip` filter.
 *
 * @return string Validated IPv4/IPv6 address (max 45 chars) or empty string.
 */
function gradientthemes_fpe_get_client_ip() {
	$raw = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	/**
	 * Filter the detected client IP address for newsletter rate limiting and logging.
	 *
	 * @param string $raw Raw IP address from REMOTE_ADDR.
	 */
	$ip = (string) apply_filters( 'gradientthemes_fpe_client_ip', $raw );
	$ip = trim( $ip );

	if ( '' !== $ip && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		return substr( $ip, 0, 45 );
	}
	return '';
}

/**
 * Create or upgrade the subscribers table.
 */
function gradientthemes_fpe_maybe_create_subscribers_table() {
	if ( GRADIENTTHEMES_FPE_SUBSCRIBERS_DB_VERSION === (string) get_option( 'horizon_store_subscribers_db' ) ) {
		return;
	}

	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = gradientthemes_fpe_subscribers_table();
	$charset = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'confirmed',
			source varchar(50) NOT NULL DEFAULT 'footer',
			ip_address varchar(45) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY status (status),
			KEY source (source),
			KEY created_at (created_at)
		) {$charset};"
	);

	update_option( 'horizon_store_subscribers_db', GRADIENTTHEMES_FPE_SUBSCRIBERS_DB_VERSION );
}
add_action( 'init', 'gradientthemes_fpe_maybe_create_subscribers_table', 5 );

/**
 * Per-IP rate limiter (short cooldown + sliding window cap).
 * Returns true when the request should be blocked.
 *
 * @param string $key     Bucket key.
 * @param int    $seconds Short cooldown window in seconds.
 * @return bool
 */
function gradientthemes_fpe_newsletter_throttled( $key = 'news', $seconds = 10 ) {
	$ip      = gradientthemes_fpe_get_client_ip();
	$ip_hash = md5( '' !== $ip ? $ip : 'unknown' );

	/**
	 * Filter newsletter rate-limit settings.
	 *
	 * @param array $config {
	 *     @type int $cooldown     Minimum seconds between consecutive attempts from the same IP.
	 *     @type int $max_attempts Maximum attempts allowed within $window seconds.
	 *     @type int $window       Window duration in seconds.
	 * }
	 */
	$config = apply_filters(
		'gradientthemes_fpe_newsletter_rate_limit',
		array(
			'cooldown'     => max( 1, (int) $seconds ),
			'max_attempts' => 5,
			'window'       => 10 * MINUTE_IN_SECONDS,
		)
	);

	$cooldown_key = 'tb_rl_' . $key . '_cd_' . $ip_hash;
	$window_key   = 'tb_rl_' . $key . '_win_' . $ip_hash;

	if ( get_transient( $cooldown_key ) ) {
		return true;
	}

	$attempts = (int) get_transient( $window_key );
	if ( $attempts >= max( 1, (int) $config['max_attempts'] ) ) {
		return true;
	}

	set_transient( $cooldown_key, 1, max( 1, (int) $config['cooldown'] ) );
	set_transient( $window_key, $attempts + 1, max( 60, (int) $config['window'] ) );

	return false;
}

/**
 * Validate, deduplicate, and store a newsletter subscriber.
 *
 * @param string $raw_email Raw email input.
 * @param array  $args      Optional parameters: honeypot, source, status, ip_address, check_rate_limit, is_admin.
 * @return array|WP_Error Result array on success, WP_Error on validation/rate-limit/DB failure.
 */
function gradientthemes_fpe_subscribe_email( $raw_email, $args = array() ) {
	$default_status = gradientthemes_fpe_sanitize_subscriber_status(
		apply_filters( 'gradientthemes_fpe_default_subscriber_status', 'confirmed' ),
		'confirmed'
	);

	$args = wp_parse_args(
		$args,
		array(
			'honeypot'         => '',
			'source'           => 'footer',
			'status'           => $default_status,
			'ip_address'       => null,
			'check_rate_limit' => true,
			'is_admin'         => false,
		)
	);

	$success_message = __( 'Thank you for subscribing!', 'gradientthemes-frontpage-elements' );

	// Silent success for bots that fill the hidden honeypot field.
	if ( ! $args['is_admin'] && '' !== trim( (string) $args['honeypot'] ) ) {
		return array(
			'status'   => 'honeypot',
			'id'       => 0,
			'message'  => $success_message,
			'existing' => false,
		);
	}

	// Sanitize and validate email.
	$email = strtolower( sanitize_email( (string) $raw_email ) );
	if ( '' === $email || ! is_email( $email ) || strlen( $email ) > 190 ) {
		return new WP_Error(
			'invalid_email',
			__( 'Please enter a valid email address.', 'gradientthemes-frontpage-elements' ),
			array(
				'http_status' => 422,
				'field'       => 'email',
			)
		);
	}

	// Rate limit frontend submissions.
	if ( $args['check_rate_limit'] && ! $args['is_admin'] && gradientthemes_fpe_newsletter_throttled( 'news', 10 ) ) {
		return new WP_Error(
			'rate_limited',
			__( 'Too many requests. Please wait a moment and try again.', 'gradientthemes-frontpage-elements' ),
			array( 'http_status' => 429 )
		);
	}

	gradientthemes_fpe_maybe_create_subscribers_table();

	$status     = gradientthemes_fpe_sanitize_subscriber_status( $args['status'], $default_status );
	$source     = gradientthemes_fpe_sanitize_subscriber_source( $args['source'], $args['is_admin'] ? 'manual' : 'footer' );
	$ip_address = null === $args['ip_address'] ? gradientthemes_fpe_get_client_ip() : substr( sanitize_text_field( (string) $args['ip_address'] ), 0, 45 );
	if ( '' !== $ip_address && ! filter_var( $ip_address, FILTER_VALIDATE_IP ) ) {
		$ip_address = '';
	}

	global $wpdb;
	$table = gradientthemes_fpe_subscribers_table();

	$existing = $wpdb->get_row(
		$wpdb->prepare(
			'SELECT id, status FROM %i WHERE email = %s',
			$table,
			$email
		)
	);

	if ( $existing ) {
		if ( $args['is_admin'] ) {
			return new WP_Error(
				'duplicate_email',
				__( 'That email address is already subscribed.', 'gradientthemes-frontpage-elements' ),
				array( 'http_status' => 409 )
			);
		}

		// Re-activate previously unsubscribed users who explicitly subscribe again.
		if ( 'unsubscribed' === $existing->status ) {
			$wpdb->update(
				$table,
				array(
					'status'     => $status,
					'source'     => $source,
					'ip_address' => $ip_address,
				),
				array( 'id' => (int) $existing->id ),
				array( '%s', '%s', '%s' ),
				array( '%d' )
			);

			return array(
				'status'   => 'resubscribed',
				'id'       => (int) $existing->id,
				'message'  => __( 'Welcome back! You have been resubscribed.', 'gradientthemes-frontpage-elements' ),
				'existing' => false,
			);
		}

		return array(
			'status'   => 'duplicate',
			'id'       => (int) $existing->id,
			'message'  => __( "You're already subscribed!", 'gradientthemes-frontpage-elements' ),
			'existing' => true,
		);
	}

	$inserted = $wpdb->insert(
		$table,
		array(
			'email'      => $email,
			'status'     => $status,
			'source'     => $source,
			'ip_address' => $ip_address,
			'created_at' => current_time( 'mysql' ),
		),
		array( '%s', '%s', '%s', '%s', '%s' )
	);

	if ( false === $inserted ) {
		// Handle concurrent duplicate insertion guarded by UNIQUE KEY email (email).
		$race_existing = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE email = %s',
				$table,
				$email
			)
		);
		if ( $race_existing ) {
			if ( $args['is_admin'] ) {
				return new WP_Error(
					'duplicate_email',
					__( 'That email address is already subscribed.', 'gradientthemes-frontpage-elements' ),
					array( 'http_status' => 409 )
				);
			}
			return array(
				'status'   => 'duplicate',
				'id'       => (int) $race_existing,
				'message'  => __( "You're already subscribed!", 'gradientthemes-frontpage-elements' ),
				'existing' => true,
			);
		}

		return new WP_Error(
			'db_insert_failed',
			__( 'Could not subscribe you right now. Please try again later.', 'gradientthemes-frontpage-elements' ),
			array( 'http_status' => 500 )
		);
	}

	$subscriber_id = (int) $wpdb->insert_id;

	/**
	 * Fires after a new subscriber is stored. Hook Mailchimp / MailerLite here.
	 *
	 * @param string $email         Subscriber email.
	 * @param int    $subscriber_id Inserted subscriber row ID.
	 * @param array  $meta          Subscriber metadata (status, source, ip_address).
	 */
	$meta = array(
		'status'     => $status,
		'source'     => $source,
		'ip_address' => $ip_address,
	);
	do_action( 'horizon_store_newsletter_subscribed', $email, $subscriber_id, $meta );
	do_action( 'terra_botanica_newsletter_subscribed', $email, $subscriber_id, $meta );

	return array(
		'status'   => 'subscribed',
		'id'       => $subscriber_id,
		'message'  => $success_message,
		'existing' => false,
	);
}

/**
 * AJAX: newsletter subscribe.
 */
function gradientthemes_fpe_ajax_newsletter() {
	check_ajax_referer( 'horizon_store_extra_nonce', 'nonce' );

	$honeypot  = isset( $_POST['tb_website'] ) ? sanitize_text_field( wp_unslash( $_POST['tb_website'] ) ) : '';
	$email_raw = isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via sanitize_email() inside helper.
	$source    = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : 'footer';

	$result = gradientthemes_fpe_subscribe_email(
		$email_raw,
		array(
			'honeypot' => $honeypot,
			'source'   => $source,
		)
	);

	if ( is_wp_error( $result ) ) {
		$data        = (array) $result->get_error_data();
		$http_status = isset( $data['http_status'] ) ? (int) $data['http_status'] : 400;
		$payload     = array( 'message' => $result->get_error_message() );
		if ( ! empty( $data['field'] ) ) {
			$payload['errors'] = array( $data['field'] => $result->get_error_message() );
		}
		wp_send_json_error( $payload, $http_status );
	}

	wp_send_json_success(
		array(
			'message'  => $result['message'],
			'existing' => ! empty( $result['existing'] ),
		)
	);
}
add_action( 'wp_ajax_horizon_store_newsletter_submit', 'gradientthemes_fpe_ajax_newsletter' );
add_action( 'wp_ajax_nopriv_horizon_store_newsletter_submit', 'gradientthemes_fpe_ajax_newsletter' );

/**
 * Standard POST fallback handler for newsletter forms using wp_nonce_field().
 */
function gradientthemes_fpe_post_newsletter_subscribe() {
	check_admin_referer( 'horizon_store_newsletter_subscribe', 'horizon_store_newsletter_nonce' );

	$honeypot  = isset( $_POST['tb_website'] ) ? sanitize_text_field( wp_unslash( $_POST['tb_website'] ) ) : '';
	$email_raw = isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via sanitize_email() inside helper.
	$source    = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : 'footer';

	$result   = gradientthemes_fpe_subscribe_email(
		$email_raw,
		array(
			'honeypot' => $honeypot,
			'source'   => $source,
		)
	);
	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$redirect = remove_query_arg( array( 'tb_sub_status' ), $redirect );

	if ( is_wp_error( $result ) ) {
		$code = $result->get_error_code();
		wp_safe_redirect( add_query_arg( 'tb_sub_status', sanitize_key( $code ), $redirect ) );
		exit;
	}

	wp_safe_redirect( add_query_arg( 'tb_sub_status', sanitize_key( $result['status'] ), $redirect ) );
	exit;
}
add_action( 'admin_post_horizon_store_newsletter_subscribe', 'gradientthemes_fpe_post_newsletter_subscribe' );
add_action( 'admin_post_nopriv_horizon_store_newsletter_subscribe', 'gradientthemes_fpe_post_newsletter_subscribe' );

/**
 * Render a standalone newsletter subscribe form with nonce, honeypot, and source tracking.
 *
 * Shortcode: [gradientthemes_fpe_newsletter source="footer" placeholder="..." button="Subscribe"]
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function gradientthemes_fpe_newsletter_shortcode( $atts = array() ) {
	if ( ! gradientthemes_fpe_newsletter_is_pro_active() ) {
		return '';
	}
	$atts = shortcode_atts(
		array(
			'source'      => 'shortcode',
			'placeholder' => __( 'Your email address', 'gradientthemes-frontpage-elements' ),
			'button'      => __( 'Subscribe', 'gradientthemes-frontpage-elements' ),
		),
		$atts,
		'gradientthemes_fpe_newsletter'
	);

	$source   = gradientthemes_fpe_sanitize_subscriber_source( $atts['source'], 'shortcode' );
	$input_id = wp_unique_id( 'tb-news-sc-' );
	$notice   = '';
	$state    = isset( $_GET['tb_sub_status'] ) ? sanitize_key( wp_unslash( $_GET['tb_sub_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$messages = array(
		'subscribed'    => array( 'success', __( 'Thank you for subscribing!', 'gradientthemes-frontpage-elements' ) ),
		'resubscribed'  => array( 'success', __( 'Welcome back! You have been resubscribed.', 'gradientthemes-frontpage-elements' ) ),
		'honeypot'      => array( 'success', __( 'Thank you for subscribing!', 'gradientthemes-frontpage-elements' ) ),
		'duplicate'     => array( 'info', __( "You're already subscribed!", 'gradientthemes-frontpage-elements' ) ),
		'invalid_email' => array( 'error', __( 'Please enter a valid email address.', 'gradientthemes-frontpage-elements' ) ),
		'rate_limited'  => array( 'error', __( 'Too many requests. Please wait a moment and try again.', 'gradientthemes-frontpage-elements' ) ),
	);
	if ( '' !== $state && isset( $messages[ $state ] ) ) {
		$notice = sprintf(
			'<p class="tb-form__status is-%1$s" role="status" aria-live="polite">%2$s</p>',
			esc_attr( $messages[ $state ][0] ),
			esc_html( $messages[ $state ][1] )
		);
	}

	ob_start();
	?>
	<form class="tb-newsletter__form tb-ajax-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-tb-ajax="horizon_store_newsletter_submit">
		<input type="hidden" name="action" value="horizon_store_newsletter_subscribe">
		<input type="hidden" name="source" value="<?php echo esc_attr( $source ); ?>">
		<?php wp_nonce_field( 'horizon_store_newsletter_subscribe', 'horizon_store_newsletter_nonce' ); ?>
		<div class="tb-newsletter__row">
			<label class="screen-reader-text" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html__( 'Email address', 'gradientthemes-frontpage-elements' ); ?></label>
			<input type="email" id="<?php echo esc_attr( $input_id ); ?>" name="email" placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>" autocomplete="email" required>
			<button type="submit" class="tb-btn tb-btn-primary tb-ajax-form__submit"><?php echo esc_html( $atts['button'] ); ?></button>
		</div>
		<span class="tb-field__error" data-error-for="email"></span>
		<div class="tb-hp" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">
			<label><?php echo esc_html__( 'Leave this field empty', 'gradientthemes-frontpage-elements' ); ?><input type="text" name="tb_website" value="" tabindex="-1" autocomplete="off"></label>
		</div>
		<?php
		if ( '' !== $notice ) {
			echo wp_kses_post( $notice );
		} else {
			echo '<p class="tb-form__status" role="status" aria-live="polite"></p>';
		}
		?>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'gradientthemes_fpe_newsletter', 'gradientthemes_fpe_newsletter_shortcode' );

/**
 * Read and sanitize active filter parameters from a request array (defaults to $_GET).
 *
 * @param array|null $source_array Optional input array.
 * @return array{s:string,status:string,source:string,date_from:string,date_to:string}
 */
function gradientthemes_fpe_subscribers_get_filters( $source_array = null ) {
	if ( null === $source_array ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter params on capability-checked admin screen.
		$source_array = $_GET;
	}

	$raw_status = isset( $source_array['status'] ) ? sanitize_key( wp_unslash( $source_array['status'] ) ) : '';
	$statuses   = gradientthemes_fpe_subscriber_statuses();
	$status     = array_key_exists( $raw_status, $statuses ) ? $raw_status : '';

	$source    = isset( $source_array['source'] ) ? substr( sanitize_key( wp_unslash( $source_array['source'] ) ), 0, 50 ) : '';
	$search    = isset( $source_array['s'] ) ? sanitize_text_field( wp_unslash( $source_array['s'] ) ) : '';
	$date_from = isset( $source_array['date_from'] ) ? gradientthemes_fpe_validate_date( wp_unslash( $source_array['date_from'] ) ) : '';
	$date_to   = isset( $source_array['date_to'] ) ? gradientthemes_fpe_validate_date( wp_unslash( $source_array['date_to'] ) ) : '';

	// Swap if user entered an inverted range.
	if ( '' !== $date_from && '' !== $date_to && $date_from > $date_to ) {
		$tmp       = $date_from;
		$date_from = $date_to;
		$date_to   = $tmp;
	}

	return array(
		's'         => $search,
		'status'    => $status,
		'source'    => $source,
		'date_from' => $date_from,
		'date_to'   => $date_to,
	);
}

/**
 * Check whether any list filter is currently active.
 *
 * @param array $filters Sanitized filters from gradientthemes_fpe_subscribers_get_filters().
 * @return bool
 */
function gradientthemes_fpe_subscribers_has_filters( $filters ) {
	foreach ( array( 's', 'status', 'source', 'date_from', 'date_to' ) as $key ) {
		if ( ! empty( $filters[ $key ] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Build a prepared-statement WHERE clause and bound arguments from sanitized filters.
 *
 * @param array $filters Sanitized filters.
 * @return array{sql:string,args:array}
 */
function gradientthemes_fpe_subscribers_build_where( $filters ) {
	global $wpdb;

	$clauses = array( '1 = 1' );
	$args    = array();

	if ( ! empty( $filters['status'] ) ) {
		$clauses[] = 'status = %s';
		$args[]    = $filters['status'];
	}

	if ( ! empty( $filters['source'] ) ) {
		$clauses[] = 'source = %s';
		$args[]    = $filters['source'];
	}

	if ( ! empty( $filters['s'] ) ) {
		$clauses[] = 'email LIKE %s';
		$args[]    = '%' . $wpdb->esc_like( $filters['s'] ) . '%';
	}

	if ( ! empty( $filters['date_from'] ) ) {
		$clauses[] = 'created_at >= %s';
		$args[]    = $filters['date_from'] . ' 00:00:00';
	}

	if ( ! empty( $filters['date_to'] ) ) {
		$clauses[] = 'created_at <= %s';
		$args[]    = $filters['date_to'] . ' 23:59:59';
	}

	return array(
		'sql'  => implode( ' AND ', $clauses ),
		'args' => $args,
	);
}

/**
 * Build the base URL for the Newsletter Subscribers admin screen, preserving active filters.
 *
 * @param array $extra Optional extra query args to add.
 * @return string
 */
function gradientthemes_fpe_subscribers_admin_url( $extra = array() ) {
	$url = admin_url( 'tools.php?page=tb-subscribers' );
	if ( ! empty( $extra ) ) {
		$url = add_query_arg( $extra, $url );
	}
	return $url;
}

/**
 * Register Tools > Newsletter Subscribers admin page and hook screen load / screen options.
 */
function gradientthemes_fpe_subscribers_menu() {
	$hook = add_management_page(
		__( 'Newsletter Subscribers', 'gradientthemes-frontpage-elements' ),
		__( 'Newsletter Subscribers', 'gradientthemes-frontpage-elements' ),
		'manage_options',
		'tb-subscribers',
		'gradientthemes_fpe_subscribers_page'
	);

	if ( $hook ) {
		add_action( 'load-' . $hook, 'gradientthemes_fpe_subscribers_screen_load' );
	}
}
add_action( 'admin_menu', 'gradientthemes_fpe_subscribers_menu' );

/**
 * Save custom Screen Options per_page value for subscribers table.
 *
 * @param mixed  $status Screen option value.
 * @param string $option Option name.
 * @param mixed  $value  Submitted value.
 * @return mixed
 */
function gradientthemes_fpe_subscribers_set_screen_option( $status, $option, $value ) {
	if ( 'horizon_store_subscribers_per_page' === $option ) {
		return max( 5, min( 200, absint( $value ) ) );
	}
	return $status;
}
add_filter( 'set-screen-option', 'gradientthemes_fpe_subscribers_set_screen_option', 10, 3 );

/**
 * Enqueue admin CSS and JS on the Newsletter Subscribers screen only.
 *
 * @param string $hook_suffix Current admin page hook suffix.
 */
function gradientthemes_fpe_subscribers_admin_assets( $hook_suffix ) {
	if ( 'tools_page_tb-subscribers' !== $hook_suffix ) {
		return;
	}

	$css_path = GRADIENTTHEMES_FPE_DIR . 'assets/css/admin-subscribers.css';
	$js_path  = GRADIENTTHEMES_FPE_DIR . 'assets/js/admin-subscribers.js';

	if ( file_exists( $css_path ) ) {
		wp_enqueue_style(
			'gradientthemes-fpe-admin-subscribers',
			GRADIENTTHEMES_FPE_URI . 'assets/css/admin-subscribers.css',
			array(),
			(string) filemtime( $css_path )
		);
	}

	if ( file_exists( $js_path ) ) {
		wp_enqueue_script(
			'gradientthemes-fpe-admin-subscribers',
			GRADIENTTHEMES_FPE_URI . 'assets/js/admin-subscribers.js',
			array(),
			(string) filemtime( $js_path ),
			true
		);
		wp_localize_script(
			'gradientthemes-fpe-admin-subscribers',
			'gtfeSubscribersAdmin',
			array(
				/* translators: %s: subscriber email address */
				'confirmDeleteOne'  => __( 'Permanently delete subscriber "%s"? This cannot be undone.', 'gradientthemes-frontpage-elements' ),
				/* translators: %d: number of selected subscribers */
				'confirmDeleteBulk' => __( 'Permanently delete %d selected subscriber(s)? This cannot be undone.', 'gradientthemes-frontpage-elements' ),
				'noSelection'       => __( 'Please select at least one subscriber first.', 'gradientthemes-frontpage-elements' ),
			)
		);
	}
}
add_action( 'admin_enqueue_scripts', 'gradientthemes_fpe_subscribers_admin_assets' );

/**
 * Handle Screen Options and bulk actions before output begins on Tools > Newsletter Subscribers.
 */
function gradientthemes_fpe_subscribers_screen_load() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	gradientthemes_fpe_maybe_create_subscribers_table();

	add_screen_option(
		'per_page',
		array(
			'label'   => __( 'Subscribers per page', 'gradientthemes-frontpage-elements' ),
			'default' => 20,
			'option'  => 'horizon_store_subscribers_per_page',
		)
	);

	// Detect bulk action submitted from the WP_List_Table form.
	$action = '';
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce verified immediately below when a bulk action is present.
	if ( isset( $_REQUEST['action'] ) && '-1' !== $_REQUEST['action'] && '' !== $_REQUEST['action'] ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = sanitize_key( wp_unslash( $_REQUEST['action'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	} elseif ( isset( $_REQUEST['action2'] ) && '-1' !== $_REQUEST['action2'] && '' !== $_REQUEST['action2'] ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = sanitize_key( wp_unslash( $_REQUEST['action2'] ) );
	}

	$allowed_bulk = array( 'bulk_delete', 'bulk_confirm', 'bulk_pending', 'bulk_unsubscribe' );
	if ( ! in_array( $action, $allowed_bulk, true ) ) {
		return;
	}

	check_admin_referer( 'bulk-subscribers' );

	$raw_ids = isset( $_REQUEST['subscriber'] ) && is_array( $_REQUEST['subscriber'] )
		? wp_unslash( $_REQUEST['subscriber'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cast with absint below.
		: array();
	$ids     = array_values( array_unique( array_filter( array_map( 'absint', $raw_ids ) ) ) );

	$filters      = gradientthemes_fpe_subscribers_get_filters( $_REQUEST );
	$redirect_arg = array_filter( $filters, 'strlen' );

	if ( empty( $ids ) ) {
		$redirect_arg['tb_notice'] = 'no_selection';
		wp_safe_redirect( gradientthemes_fpe_subscribers_admin_url( $redirect_arg ) );
		exit;
	}

	global $wpdb;
	$table        = gradientthemes_fpe_subscribers_table();
	$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );

	if ( 'bulk_delete' === $action ) {
		$sql = "DELETE FROM %i WHERE id IN ({$placeholders})";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$affected                  = (int) $wpdb->query( $wpdb->prepare( $sql, array_merge( array( $table ), $ids ) ) );
		$redirect_arg['tb_notice'] = 'bulk_deleted';
		$redirect_arg['tb_count']  = $affected;
	} else {
		$status_map                = array(
			'bulk_confirm'     => 'confirmed',
			'bulk_pending'     => 'pending',
			'bulk_unsubscribe' => 'unsubscribed',
		);
		$new_status                = $status_map[ $action ];
		$sql                       = "UPDATE %i SET status = %s WHERE id IN ({$placeholders})";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$affected                  = (int) $wpdb->query( $wpdb->prepare( $sql, array_merge( array( $table, $new_status ), $ids ) ) );
		$redirect_arg['tb_notice'] = 'bulk_updated';
		$redirect_arg['tb_count']  = $affected;
	}

	wp_safe_redirect( gradientthemes_fpe_subscribers_admin_url( $redirect_arg ) );
	exit;
}

/**
 * Render feedback notices on the Newsletter Subscribers admin page.
 */
function gradientthemes_fpe_subscribers_render_notice() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only feedback flag from redirect.
	if ( empty( $_GET['tb_notice'] ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$notice = sanitize_key( wp_unslash( $_GET['tb_notice'] ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$count  = isset( $_GET['tb_count'] ) ? absint( $_GET['tb_count'] ) : 0;

	$type    = 'success';
	$message = '';

	switch ( $notice ) {
		case 'deleted':
			$message = __( 'Subscriber permanently deleted.', 'gradientthemes-frontpage-elements' );
			break;
		case 'bulk_deleted':
			/* translators: %d: number of deleted subscribers */
			$message = sprintf( _n( '%d subscriber permanently deleted.', '%d subscribers permanently deleted.', $count, 'gradientthemes-frontpage-elements' ), $count );
			break;
		case 'updated':
			$message = __( 'Subscriber status updated.', 'gradientthemes-frontpage-elements' );
			break;
		case 'bulk_updated':
			/* translators: %d: number of updated subscribers */
			$message = sprintf( _n( 'Updated status for %d subscriber.', 'Updated status for %d subscribers.', $count, 'gradientthemes-frontpage-elements' ), $count );
			break;
		case 'added':
			$message = __( 'Subscriber added successfully.', 'gradientthemes-frontpage-elements' );
			break;
		case 'duplicate_email':
			$type    = 'warning';
			$message = __( 'That email address is already subscribed.', 'gradientthemes-frontpage-elements' );
			break;
		case 'invalid_email':
			$type    = 'error';
			$message = __( 'Please enter a valid email address.', 'gradientthemes-frontpage-elements' );
			break;
		case 'no_selection':
			$type    = 'warning';
			$message = __( 'No subscribers were selected.', 'gradientthemes-frontpage-elements' );
			break;
		case 'error':
			$type    = 'error';
			$message = __( 'Action could not be completed. Please try again.', 'gradientthemes-frontpage-elements' );
			break;
	}

	if ( '' === $message ) {
		return;
	}

	printf(
		'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
		esc_attr( $type ),
		esc_html( $message )
	);
}

/**
 * Render the Tools > Newsletter Subscribers admin page using WP_List_Table.
 */
function gradientthemes_fpe_subscribers_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'gradientthemes-frontpage-elements' ), 403 );
	}

	gradientthemes_fpe_maybe_create_subscribers_table();

	require_once GRADIENTTHEMES_FPE_DIR . 'inc/class-subscribers-list-table.php';

	$list_table = new Gradientthemes_FPE_Subscribers_List_Table();
	$list_table->prepare_items();

	$filters     = gradientthemes_fpe_subscribers_get_filters();
	$has_filters = gradientthemes_fpe_subscribers_has_filters( $filters );

	$export_all_url = wp_nonce_url(
		admin_url( 'admin-post.php?action=horizon_store_export_subscribers' ),
		'horizon_store_export_subscribers'
	);

	$export_filtered_url = '';
	if ( $has_filters ) {
		$export_args           = array_filter( $filters, 'strlen' );
		$export_args['action'] = 'horizon_store_export_subscribers';
		$export_filtered_url   = wp_nonce_url(
			add_query_arg( $export_args, admin_url( 'admin-post.php' ) ),
			'horizon_store_export_subscribers'
		);
	}

	$statuses = gradientthemes_fpe_subscriber_statuses();
	$sources  = gradientthemes_fpe_subscriber_sources();
	?>
	<div class="wrap tb-subscribers-wrap">
		<h1 class="wp-heading-inline"><?php echo esc_html__( 'Newsletter Subscribers', 'gradientthemes-frontpage-elements' ); ?></h1>

		<button type="button" class="page-title-action tb-toggle-add-form" aria-expanded="false" aria-controls="tb-add-subscriber-panel">
			<?php echo esc_html__( 'Add Subscriber', 'gradientthemes-frontpage-elements' ); ?>
		</button>

		<?php if ( $has_filters && '' !== $export_filtered_url ) : ?>
			<a class="page-title-action" href="<?php echo esc_url( $export_filtered_url ); ?>">
				<?php echo esc_html__( 'Export Filtered CSV', 'gradientthemes-frontpage-elements' ); ?>
			</a>
		<?php endif; ?>

		<a class="page-title-action" href="<?php echo esc_url( $export_all_url ); ?>">
			<?php echo esc_html( $has_filters ? __( 'Export All CSV', 'gradientthemes-frontpage-elements' ) : __( 'Export CSV', 'gradientthemes-frontpage-elements' ) ); ?>
		</a>

		<hr class="wp-header-end">

		<?php gradientthemes_fpe_subscribers_render_notice(); ?>

		<div id="tb-add-subscriber-panel" class="tb-add-subscriber-panel" hidden>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tb-add-subscriber-form">
				<input type="hidden" name="action" value="horizon_store_add_subscriber">
				<?php wp_nonce_field( 'horizon_store_add_subscriber', 'horizon_store_add_subscriber_nonce' ); ?>

				<div class="tb-add-subscriber-field">
					<label for="tb-add-email"><?php echo esc_html__( 'Email', 'gradientthemes-frontpage-elements' ); ?></label>
					<input type="email" id="tb-add-email" name="email" required placeholder="subscriber@example.com" class="regular-text">
				</div>

				<div class="tb-add-subscriber-field">
					<label for="tb-add-status"><?php echo esc_html__( 'Status', 'gradientthemes-frontpage-elements' ); ?></label>
					<select id="tb-add-status" name="status">
						<?php foreach ( $statuses as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="tb-add-subscriber-field">
					<label for="tb-add-source"><?php echo esc_html__( 'Source', 'gradientthemes-frontpage-elements' ); ?></label>
					<select id="tb-add-source" name="source">
						<?php foreach ( $sources as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( 'manual', $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="tb-add-subscriber-actions">
					<?php submit_button( __( 'Add Subscriber', 'gradientthemes-frontpage-elements' ), 'primary', 'submit', false ); ?>
				</div>
			</form>
		</div>

		<?php $list_table->views(); ?>

		<form id="tb-subscribers-filter-form" method="get">
			<input type="hidden" name="page" value="tb-subscribers">
			<?php if ( '' !== $filters['status'] ) : ?>
				<input type="hidden" name="status" value="<?php echo esc_attr( $filters['status'] ); ?>">
			<?php endif; ?>
			<?php
			$list_table->search_box( __( 'Search Email', 'gradientthemes-frontpage-elements' ), 'tb-subscriber-search' );
			$list_table->display();
			?>
		</form>
	</div>
	<?php
}

/**
 * Admin action: manually add a subscriber.
 */
function gradientthemes_fpe_admin_add_subscriber() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'gradientthemes-frontpage-elements' ), 403 );
	}
	check_admin_referer( 'horizon_store_add_subscriber', 'horizon_store_add_subscriber_nonce' );

	$email_raw = isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via sanitize_email() inside helper.
	$status    = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'confirmed';
	$source    = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : 'manual';

	$result = gradientthemes_fpe_subscribe_email(
		$email_raw,
		array(
			'status'           => $status,
			'source'           => $source,
			'ip_address'       => '',
			'check_rate_limit' => false,
			'is_admin'         => true,
		)
	);

	if ( is_wp_error( $result ) ) {
		$code = in_array( $result->get_error_code(), array( 'invalid_email', 'duplicate_email' ), true )
			? $result->get_error_code()
			: 'error';
		wp_safe_redirect( gradientthemes_fpe_subscribers_admin_url( array( 'tb_notice' => $code ) ) );
		exit;
	}

	wp_safe_redirect( gradientthemes_fpe_subscribers_admin_url( array( 'tb_notice' => 'added' ) ) );
	exit;
}
add_action( 'admin_post_horizon_store_add_subscriber', 'gradientthemes_fpe_admin_add_subscriber' );

/**
 * Sanitize a cell value before writing to CSV to prevent spreadsheet formula injection.
 *
 * @param string $value Raw cell value.
 * @return string
 */
function gradientthemes_fpe_csv_safe_cell( $value ) {
	$value = (string) $value;
	if ( preg_match( '/^[=+\-@\t\r]/', $value ) ) {
		return "'" . $value;
	}
	return $value;
}

/**
 * Admin action: export subscribers as CSV (supports optional active filters).
 */
function gradientthemes_fpe_export_subscribers() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'gradientthemes-frontpage-elements' ), 403 );
	}
	check_admin_referer( 'horizon_store_export_subscribers' );

	gradientthemes_fpe_maybe_create_subscribers_table();

	global $wpdb;
	$table   = gradientthemes_fpe_subscribers_table();
	$filters = gradientthemes_fpe_subscribers_get_filters( $_GET );
	$where   = gradientthemes_fpe_subscribers_build_where( $filters );

	$sql = "SELECT email, status, source, ip_address, created_at FROM %i WHERE {$where['sql']} ORDER BY id ASC";
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( array( $table ), $where['args'] ) ) );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );

	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fputcsv( $out, array( 'email', 'status', 'source', 'ip_address', 'subscribed_at' ) );
	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			fputcsv(
				$out,
				array(
					gradientthemes_fpe_csv_safe_cell( $row->email ),
					gradientthemes_fpe_csv_safe_cell( $row->status ),
					gradientthemes_fpe_csv_safe_cell( $row->source ),
					gradientthemes_fpe_csv_safe_cell( $row->ip_address ),
					gradientthemes_fpe_csv_safe_cell( $row->created_at ),
				)
			);
		}
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
}
add_action( 'admin_post_horizon_store_export_subscribers', 'gradientthemes_fpe_export_subscribers' );

/**
 * Admin action: delete a single subscriber.
 */
function gradientthemes_fpe_delete_subscriber() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'gradientthemes-frontpage-elements' ), 403 );
	}
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'horizon_store_delete_subscriber_' . $id );

	if ( $id > 0 ) {
		global $wpdb;
		$table = gradientthemes_fpe_subscribers_table();
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE id = %d',
				$table,
				$id
			)
		);
	}

	$redirect = wp_get_referer();
	if ( $redirect && false !== strpos( $redirect, 'page=tb-subscribers' ) ) {
		$redirect = remove_query_arg( array( 'tb_notice', 'tb_count' ), $redirect );
		$redirect = add_query_arg( 'tb_notice', 'deleted', $redirect );
	} else {
		$redirect = gradientthemes_fpe_subscribers_admin_url( array( 'tb_notice' => 'deleted' ) );
	}

	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_horizon_store_delete_subscriber', 'gradientthemes_fpe_delete_subscriber' );

/**
 * Admin action: update a single subscriber's status.
 */
function gradientthemes_fpe_update_subscriber_status() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'gradientthemes-frontpage-elements' ), 403 );
	}

	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	check_admin_referer( 'horizon_store_update_subscriber_status_' . $id );

	$raw_status = isset( $_GET['new_status'] ) ? sanitize_key( wp_unslash( $_GET['new_status'] ) ) : '';
	$statuses   = gradientthemes_fpe_subscriber_statuses();
	$notice     = 'error';

	if ( $id > 0 && array_key_exists( $raw_status, $statuses ) ) {
		global $wpdb;
		$table = gradientthemes_fpe_subscribers_table();
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE %i SET status = %s WHERE id = %d',
				$table,
				$raw_status,
				$id
			)
		);
		$notice = 'updated';
	}

	$redirect = wp_get_referer();
	if ( $redirect && false !== strpos( $redirect, 'page=tb-subscribers' ) ) {
		$redirect = remove_query_arg( array( 'tb_notice', 'tb_count' ), $redirect );
		$redirect = add_query_arg( 'tb_notice', $notice, $redirect );
	} else {
		$redirect = gradientthemes_fpe_subscribers_admin_url( array( 'tb_notice' => $notice ) );
	}

	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_horizon_store_update_subscriber_status', 'gradientthemes_fpe_update_subscriber_status' );

/* ==========================================================================
   Newsletter Home Section (Customizer, Registry, Renderer & AJAX Script)
   ========================================================================== */

/**
 * Check whether Pro features are active for the Newsletter Subscription Handler & form.
 *
 * @return bool
 */
function gradientthemes_fpe_newsletter_is_pro_active() {
	return true;
}

/**
 * Default Newsletter Home Section settings (keys without the "tb_hs_" prefix).
 *
 * @return array<string, mixed>
 */
function gradientthemes_fpe_newsletter_defaults() {
	return array(
		'news_enable'      => true,
		'news_title'       => __( 'Join Our Newsletter', 'gradientthemes-frontpage-elements' ),
		'news_text'        => __( 'Get fresh arrivals, offers and care tips straight to your inbox.', 'gradientthemes-frontpage-elements' ),
		'news_placeholder' => __( 'Your email address', 'gradientthemes-frontpage-elements' ),
		'news_button'      => __( 'Subscribe', 'gradientthemes-frontpage-elements' ),
		'news_mode'        => 'builtin',
		'news_shortcode'   => '',
		'news_bg_color'    => '',
		'news_text_color'  => '',
	);
}

/**
 * Get a Newsletter Home Section theme mod with default fallback.
 *
 * @param string $key Setting key without "tb_hs_" prefix.
 * @return mixed
 */
function gradientthemes_fpe_news_opt( $key ) {
	$defaults = gradientthemes_fpe_newsletter_defaults();
	return get_theme_mod( 'tb_hs_' . $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
}

/**
 * Register the Newsletter Section in the theme's Home Sections registry.
 *
 * @param array $sections Registered Home Sections.
 * @return array
 */
function gradientthemes_fpe_register_newsletter_home_section( $sections ) {
	if ( ! gradientthemes_fpe_newsletter_is_pro_active() ) {
		return $sections;
	}
	if ( ! isset( $sections['newsletter'] ) ) {
		$sections['newsletter'] = __( 'Newsletter Section', 'gradientthemes-frontpage-elements' );
	}
	return $sections;
}
add_filter( 'horizon_store_home_sections_registry', 'gradientthemes_fpe_register_newsletter_home_section', 15 );

/**
 * Register Newsletter Section Customizer controls inside the theme's Home Sections panel.
 *
 * @param WP_Customize_Manager $wpc Customizer manager.
 */
function gradientthemes_fpe_newsletter_customize_register( $wpc ) {
	if ( ! gradientthemes_fpe_newsletter_is_pro_active() || ! $wpc->get_panel( 'tb_home_sections' ) ) {
		return;
	}

	$defaults = gradientthemes_fpe_newsletter_defaults();
	$s        = 'tb_hs_news';

	$wpc->add_section(
		$s,
		array(
			'title'    => esc_html__( 'Newsletter Section', 'gradientthemes-frontpage-elements' ),
			'panel'    => 'tb_home_sections',
			'priority' => 120,
		)
	);

	$text_fields = array(
		'news_title'       => array( 'text', __( 'Heading', 'gradientthemes-frontpage-elements' ), 'sanitize_text_field' ),
		'news_text'        => array( 'textarea', __( 'Short Text', 'gradientthemes-frontpage-elements' ), 'sanitize_textarea_field' ),
		'news_placeholder' => array( 'text', __( 'Email Placeholder', 'gradientthemes-frontpage-elements' ), 'sanitize_text_field' ),
		'news_button'      => array( 'text', __( 'Button Text', 'gradientthemes-frontpage-elements' ), 'sanitize_text_field' ),
	);
	foreach ( $text_fields as $key => $cfg ) {
		$wpc->add_setting(
			'tb_hs_' . $key,
			array(
				'default'           => $defaults[ $key ],
				'sanitize_callback' => $cfg[2],
				'transport'         => 'refresh',
			)
		);
		$wpc->add_control(
			'tb_hs_' . $key,
			array(
				'type'    => $cfg[0],
				'section' => $s,
				'label'   => $cfg[1],
			)
		);
	}

	$wpc->add_setting(
		'tb_hs_news_mode',
		array(
			'default'           => $defaults['news_mode'],
			'sanitize_callback' => function ( $val ) {
				return in_array( $val, array( 'builtin', 'shortcode' ), true ) ? $val : 'builtin';
			},
			'transport'         => 'refresh',
		)
	);
	$wpc->add_control(
		'tb_hs_news_mode',
		array(
			'type'    => 'select',
			'section' => $s,
			'label'   => __( 'Subscription Handler', 'gradientthemes-frontpage-elements' ),
			'choices' => array(
				'builtin'   => __( 'Built-in (saved in database, see Tools ▸ Newsletter Subscribers)', 'gradientthemes-frontpage-elements' ),
				'shortcode' => __( 'Custom shortcode (Mailchimp, MailerLite, ...)', 'gradientthemes-frontpage-elements' ),
			),
		)
	);

	$wpc->add_setting(
		'tb_hs_news_shortcode',
		array(
			'default'           => $defaults['news_shortcode'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);
	$wpc->add_control(
		'tb_hs_news_shortcode',
		array(
			'type'            => 'text',
			'section'         => $s,
			'label'           => __( 'Form Shortcode', 'gradientthemes-frontpage-elements' ),
			'active_callback' => function () {
				return 'shortcode' === gradientthemes_fpe_news_opt( 'news_mode' );
			},
		)
	);

	$wpc->add_setting(
		'tb_hs_news_bg_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'refresh',
		)
	);
	$wpc->add_control(
		new WP_Customize_Color_Control(
			$wpc,
			'tb_hs_news_bg_color',
			array(
				'section'     => $s,
				'label'       => __( 'Background Color', 'gradientthemes-frontpage-elements' ),
				'description' => __( 'Leave empty for a transparent background.', 'gradientthemes-frontpage-elements' ),
			)
		)
	);

	$wpc->add_setting(
		'tb_hs_news_text_color',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
			'transport'         => 'refresh',
		)
	);
	$wpc->add_control(
		new WP_Customize_Color_Control(
			$wpc,
			'tb_hs_news_text_color',
			array(
				'section'     => $s,
				'label'       => __( 'Text Color', 'gradientthemes-frontpage-elements' ),
				'description' => __( 'Leave empty to use the default body text color.', 'gradientthemes-frontpage-elements' ),
			)
		)
	);

	if ( isset( $wpc->selective_refresh ) ) {
		$wpc->selective_refresh->add_partial(
			'tb_home_news',
			array(
				'selector'            => '.tb-newsletter .tb-newsletter__title, .tb-newsletter:not(:has(.tb-newsletter__title))',
				'settings'            => array( 'tb_hs_news_title' ),
				'container_inclusive' => false,
				'fallback_refresh'    => true,
			)
		);
	}
}
add_action( 'customize_register', 'gradientthemes_fpe_newsletter_customize_register', 25 );

/**
 * Enqueue plugin newsletter AJAX form script on front-end pages.
 */
function gradientthemes_fpe_newsletter_enqueue_script() {
	if ( is_admin() || ! gradientthemes_fpe_newsletter_is_pro_active() ) {
		return;
	}
	$js = GRADIENTTHEMES_FPE_DIR . 'assets/js/home-newsletter.js';
	if ( ! file_exists( $js ) ) {
		return;
	}
	wp_enqueue_script(
		'gradientthemes-fpe-newsletter',
		GRADIENTTHEMES_FPE_URI . 'assets/js/home-newsletter.js',
		array(),
		filemtime( $js ),
		true
	);
	wp_localize_script(
		'gradientthemes-fpe-newsletter',
		'horizonStoreExtraParams',
		array(
			'ajaxUrl'  => esc_url( admin_url( 'admin-ajax.php' ) ),
			'nonce'    => wp_create_nonce( 'horizon_store_extra_nonce' ),
			'required' => __( 'This field is required.', 'gradientthemes-frontpage-elements' ),
			'email'    => __( 'Please enter a valid email address.', 'gradientthemes-frontpage-elements' ),
			'short'    => __( 'Please write a few more words.', 'gradientthemes-frontpage-elements' ),
			'sending'  => __( 'Sending…', 'gradientthemes-frontpage-elements' ),
			'error'    => __( 'Something went wrong. Please try again.', 'gradientthemes-frontpage-elements' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'gradientthemes_fpe_newsletter_enqueue_script', 25 );

/**
 * Render the Newsletter Home Section via the theme's Home Sections action hook.
 */
function gradientthemes_fpe_render_newsletter_section() {
	if ( ! gradientthemes_fpe_newsletter_is_pro_active() ) {
		return;
	}
	if ( function_exists( 'horizon_store_is_home_section_enabled' ) && ! horizon_store_is_home_section_enabled( 'newsletter' ) ) {
		return;
	}

	$custom     = ( 'shortcode' === gradientthemes_fpe_news_opt( 'news_mode' ) ) ? trim( (string) gradientthemes_fpe_news_opt( 'news_shortcode' ) ) : '';
	$bg_color   = sanitize_hex_color( (string) gradientthemes_fpe_news_opt( 'news_bg_color' ) );
	$text_color = sanitize_hex_color( (string) gradientthemes_fpe_news_opt( 'news_text_color' ) );
	$style      = '';
	if ( $bg_color ) {
		$style .= '--tb-news-bg:' . $bg_color . ';';
	}
	if ( $text_color ) {
		$style .= '--tb-news-text:' . $text_color . ';';
	}
	$title = (string) gradientthemes_fpe_news_opt( 'news_title' );
	$text  = (string) gradientthemes_fpe_news_opt( 'news_text' );
	?>
	<section class="tb-newsletter"<?php echo $style ? ' style="' . esc_attr( $style ) . '"' : ''; ?>>
		<div class="tb-container">
			<div class="tb-newsletter__inner">
				<?php if ( '' !== $title ) : ?>
					<h2 class="tb-newsletter__title"><?php echo esc_html( $title ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $text ) : ?>
					<p class="tb-newsletter__text"><?php echo esc_html( $text ); ?></p>
				<?php endif; ?>
				<?php
				if ( '' !== $custom ) {
					echo '<div class="tb-newsletter__custom">' . wp_kses( do_shortcode( $custom ), gradientthemes_fpe_html_allowed_html() ) . '</div>';
				} else {
					echo wp_kses(
						gradientthemes_fpe_newsletter_shortcode(
							array(
								'source'      => 'homepage',
								'placeholder' => (string) gradientthemes_fpe_news_opt( 'news_placeholder' ),
								'button'      => (string) gradientthemes_fpe_news_opt( 'news_button' ),
							)
						),
						gradientthemes_fpe_html_allowed_html()
					);
				}
				?>
			</div>
		</div>
	</section>
	<?php
}
add_action( 'horizon_store_home_section_newsletter', 'gradientthemes_fpe_render_newsletter_section' );
