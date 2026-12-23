<?php
/**
 * Gradient Front Page Elements - WP_List_Table implementation for Newsletter Subscribers.
 *
 * @package Gradientthemes_FPE
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Subscribers list table with pagination, sorting, email search, status/source/date filters,
 * row actions, and bulk actions.
 */
class Gradientthemes_FPE_Subscribers_List_Table extends WP_List_Table {

	/**
	 * Active sanitized filters.
	 *
	 * @var array{s:string,status:string,source:string,date_from:string,date_to:string}
	 */
	protected $filters = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'subscriber',
				'plural'   => 'subscribers',
				'ajax'     => false,
			)
		);

		$this->filters = gradientthemes_fpe_subscribers_get_filters();
	}

	/**
	 * Columns rendered in the table.
	 *
	 * @return array<string, string>
	 */
	public function get_columns() {
		return array(
			'cb'         => '<input type="checkbox" />',
			'email'      => __( 'Email', 'gradientthemes-frontpage-elements' ),
			'status'     => __( 'Status', 'gradientthemes-frontpage-elements' ),
			'source'     => __( 'Source', 'gradientthemes-frontpage-elements' ),
			'ip_address' => __( 'IP Address', 'gradientthemes-frontpage-elements' ),
			'created_at' => __( 'Subscribed', 'gradientthemes-frontpage-elements' ),
		);
	}

	/**
	 * Primary column name (used for responsive mobile view and row actions).
	 *
	 * @return string
	 */
	protected function get_default_primary_column_name() {
		return 'email';
	}

	/**
	 * Sortable columns.
	 *
	 * @return array<string, array{0:string,1:bool}>
	 */
	protected function get_sortable_columns() {
		return array(
			'email'      => array( 'email', false ),
			'status'     => array( 'status', false ),
			'source'     => array( 'source', false ),
			'created_at' => array( 'created_at', true ),
		);
	}

	/**
	 * Bulk actions dropdown options.
	 *
	 * @return array<string, string>
	 */
	protected function get_bulk_actions() {
		return array(
			'bulk_confirm'     => __( 'Mark as Confirmed', 'gradientthemes-frontpage-elements' ),
			'bulk_pending'     => __( 'Mark as Pending', 'gradientthemes-frontpage-elements' ),
			'bulk_unsubscribe' => __( 'Mark as Unsubscribed', 'gradientthemes-frontpage-elements' ),
			'bulk_delete'      => __( 'Delete Permanently', 'gradientthemes-frontpage-elements' ),
		);
	}

	/**
	 * Status filter views displayed above the table (All | Confirmed | Pending | Unsubscribed).
	 *
	 * @return array<string, string>
	 */
	protected function get_views() {
		global $wpdb;
		$table = gradientthemes_fpe_subscribers_table();

		$counts = array(
			'all'          => 0,
			'confirmed'    => 0,
			'pending'      => 0,
			'unsubscribed' => 0,
		);

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT status, COUNT(*) AS cnt FROM %i GROUP BY status',
				$table
			)
		);

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$cnt            = (int) $row->cnt;
				$counts['all'] += $cnt;
				if ( isset( $counts[ $row->status ] ) ) {
					$counts[ $row->status ] = $cnt;
				}
			}
		}

		$current  = $this->filters['status'];
		$base_url = gradientthemes_fpe_subscribers_admin_url();
		$views    = array();

		$views['all'] = sprintf(
			'<a href="%1$s" class="%2$s">%3$s <span class="count">(%4$s)</span></a>',
			esc_url( $base_url ),
			'' === $current ? 'current' : '',
			esc_html__( 'All', 'gradientthemes-frontpage-elements' ),
			esc_html( number_format_i18n( $counts['all'] ) )
		);

		foreach ( gradientthemes_fpe_subscriber_statuses() as $slug => $label ) {
			$url            = add_query_arg( 'status', $slug, $base_url );
			$views[ $slug ] = sprintf(
				'<a href="%1$s" class="%2$s">%3$s <span class="count">(%4$s)</span></a>',
				esc_url( $url ),
				$current === $slug ? 'current' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( isset( $counts[ $slug ] ) ? $counts[ $slug ] : 0 ) )
			);
		}

		return $views;
	}

	/**
	 * Source & date range filter controls rendered in the top table navigation bar.
	 *
	 * @param string $which Top or bottom tablenav.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		global $wpdb;
		$table = gradientthemes_fpe_subscribers_table();

		$known_sources = gradientthemes_fpe_subscriber_sources();
		$db_sources    = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT source FROM %i WHERE source <> %s ORDER BY source ASC",
				$table,
				''
			)
		);

		$source_options = $known_sources;
		if ( is_array( $db_sources ) ) {
			foreach ( $db_sources as $src ) {
				$src = sanitize_key( (string) $src );
				if ( '' !== $src && ! isset( $source_options[ $src ] ) ) {
					$source_options[ $src ] = gradientthemes_fpe_subscriber_source_label( $src );
				}
			}
		}

		$has_filters = gradientthemes_fpe_subscribers_has_filters( $this->filters );
		?>
		<div class="alignleft actions tb-subscribers-filters">
			<label class="screen-reader-text" for="tb-filter-source"><?php echo esc_html__( 'Filter by source', 'gradientthemes-frontpage-elements' ); ?></label>
			<select name="source" id="tb-filter-source">
				<option value=""><?php echo esc_html__( 'All sources', 'gradientthemes-frontpage-elements' ); ?></option>
				<?php foreach ( $source_options as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $this->filters['source'], $slug ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<label for="tb-filter-date-from" class="tb-date-filter-label"><?php echo esc_html__( 'From:', 'gradientthemes-frontpage-elements' ); ?></label>
			<input type="date" id="tb-filter-date-from" name="date_from" value="<?php echo esc_attr( $this->filters['date_from'] ); ?>" class="tb-date-input">

			<label for="tb-filter-date-to" class="tb-date-filter-label"><?php echo esc_html__( 'To:', 'gradientthemes-frontpage-elements' ); ?></label>
			<input type="date" id="tb-filter-date-to" name="date_to" value="<?php echo esc_attr( $this->filters['date_to'] ); ?>" class="tb-date-input">

			<?php submit_button( __( 'Filter', 'gradientthemes-frontpage-elements' ), '', 'filter_action', false ); ?>

			<?php if ( $has_filters ) : ?>
				<a href="<?php echo esc_url( gradientthemes_fpe_subscribers_admin_url() ); ?>" class="button tb-reset-filters">
					<?php echo esc_html__( 'Reset', 'gradientthemes-frontpage-elements' ); ?>
				</a>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Empty state message.
	 */
	public function no_items() {
		if ( gradientthemes_fpe_subscribers_has_filters( $this->filters ) ) {
			echo esc_html__( 'No subscribers match the current search or filter criteria.', 'gradientthemes-frontpage-elements' );
		} else {
			echo esc_html__( 'No subscribers yet.', 'gradientthemes-frontpage-elements' );
		}
	}

	/**
	 * Checkbox column.
	 *
	 * @param object $item Subscriber row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="subscriber[]" value="%1$d" aria-label="%2$s" />',
			(int) $item->id,
			/* translators: %s: subscriber email address */
			esc_attr( sprintf( __( 'Select %s', 'gradientthemes-frontpage-elements' ), $item->email ) )
		);
	}

	/**
	 * Email column with quick status actions and confirmed delete action.
	 *
	 * @param object $item Subscriber row.
	 * @return string
	 */
	protected function column_email( $item ) {
		$id      = (int) $item->id;
		$email   = (string) $item->email;
		$status  = (string) $item->status;
		$actions = array();

		if ( 'confirmed' !== $status ) {
			$confirm_url        = wp_nonce_url(
				add_query_arg(
					array(
						'action'     => 'horizon_store_update_subscriber_status',
						'id'         => $id,
						'new_status' => 'confirmed',
					),
					admin_url( 'admin-post.php' )
				),
				'horizon_store_update_subscriber_status_' . $id
			);
			$actions['confirm'] = sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $confirm_url ),
				esc_html__( 'Confirm', 'gradientthemes-frontpage-elements' )
			);
		}

		if ( 'pending' !== $status ) {
			$pending_url        = wp_nonce_url(
				add_query_arg(
					array(
						'action'     => 'horizon_store_update_subscriber_status',
						'id'         => $id,
						'new_status' => 'pending',
					),
					admin_url( 'admin-post.php' )
				),
				'horizon_store_update_subscriber_status_' . $id
			);
			$actions['pending'] = sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $pending_url ),
				esc_html__( 'Mark Pending', 'gradientthemes-frontpage-elements' )
			);
		}

		if ( 'unsubscribed' !== $status ) {
			$unsub_url              = wp_nonce_url(
				add_query_arg(
					array(
						'action'     => 'horizon_store_update_subscriber_status',
						'id'         => $id,
						'new_status' => 'unsubscribed',
					),
					admin_url( 'admin-post.php' )
				),
				'horizon_store_update_subscriber_status_' . $id
			);
			$actions['unsubscribe'] = sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $unsub_url ),
				esc_html__( 'Unsubscribe', 'gradientthemes-frontpage-elements' )
			);
		}

		$delete_url        = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'horizon_store_delete_subscriber',
					'id'     => $id,
				),
				admin_url( 'admin-post.php' )
			),
			'horizon_store_delete_subscriber_' . $id
		);
		$actions['delete'] = sprintf(
			'<a href="%1$s" class="tb-delete-subscriber" data-email="%2$s">%3$s</a>',
			esc_url( $delete_url ),
			esc_attr( $email ),
			esc_html__( 'Delete', 'gradientthemes-frontpage-elements' )
		);

		return sprintf(
			'<strong>%1$s</strong>%2$s',
			esc_html( $email ),
			$this->row_actions( $actions )
		);
	}

	/**
	 * Status badge column.
	 *
	 * @param object $item Subscriber row.
	 * @return string
	 */
	protected function column_status( $item ) {
		$statuses = gradientthemes_fpe_subscriber_statuses();
		$status   = gradientthemes_fpe_sanitize_subscriber_status( $item->status, 'confirmed' );
		$label    = isset( $statuses[ $status ] ) ? $statuses[ $status ] : ucfirst( $status );

		return sprintf(
			'<span class="tb-sub-badge tb-sub-badge--%1$s">%2$s</span>',
			esc_attr( $status ),
			esc_html( $label )
		);
	}

	/**
	 * Source column.
	 *
	 * @param object $item Subscriber row.
	 * @return string
	 */
	protected function column_source( $item ) {
		return esc_html( gradientthemes_fpe_subscriber_source_label( $item->source ) );
	}

	/**
	 * IP address column.
	 *
	 * @param object $item Subscriber row.
	 * @return string
	 */
	protected function column_ip_address( $item ) {
		$ip = isset( $item->ip_address ) ? trim( (string) $item->ip_address ) : '';
		if ( '' === $ip ) {
			return '<span class="tb-sub-muted">&mdash;</span>';
		}
		return '<code>' . esc_html( $ip ) . '</code>';
	}

	/**
	 * Subscribed date column.
	 *
	 * @param object $item Subscriber row.
	 * @return string
	 */
	protected function column_created_at( $item ) {
		$raw       = (string) $item->created_at;
		$formatted = mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $raw );
		return sprintf(
			'<abbr title="%1$s">%2$s</abbr>',
			esc_attr( $raw ),
			esc_html( $formatted ? $formatted : $raw )
		);
	}

	/**
	 * Fallback column renderer.
	 *
	 * @param object $item        Subscriber row.
	 * @param string $column_name Column key.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		return isset( $item->$column_name ) ? esc_html( (string) $item->$column_name ) : '';
	}

	/**
	 * Query filtered, sorted, paginated subscribers using prepared statements.
	 */
	public function prepare_items() {
		global $wpdb;

		$table    = gradientthemes_fpe_subscribers_table();
		$per_page = $this->get_items_per_page( 'horizon_store_subscribers_per_page', 20 );
		$paged    = max( 1, $this->get_pagenum() );
		$offset   = ( $paged - 1 ) * $per_page;

		$allowed_orderby = array(
			'email'      => 'email',
			'status'     => 'status',
			'source'     => 'source',
			'created_at' => 'created_at',
			'id'         => 'id',
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sorting query args, strictly allowlisted.
		$raw_orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'created_at';
		$orderby     = isset( $allowed_orderby[ $raw_orderby ] ) ? $allowed_orderby[ $raw_orderby ] : 'created_at';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sorting query args, strictly allowlisted.
		$raw_order = isset( $_GET['order'] ) ? strtoupper( sanitize_key( wp_unslash( $_GET['order'] ) ) ) : 'DESC';
		$order     = 'ASC' === $raw_order ? 'ASC' : 'DESC';

		$where = gradientthemes_fpe_subscribers_build_where( $this->filters );

		$count_sql = "SELECT COUNT(*) FROM %i WHERE {$where['sql']}";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$total_items = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, array_merge( array( $table ), $where['args'] ) ) );

		$items_sql  = "SELECT id, email, status, source, ip_address, created_at FROM %i WHERE {$where['sql']} ORDER BY %i {$order}, id DESC LIMIT %d OFFSET %d";
		$items_args = array_merge( array( $table ), $where['args'], array( $orderby, $per_page, $offset ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$this->items = $wpdb->get_results( $wpdb->prepare( $items_sql, $items_args ) );

		$this->_column_headers = array(
			$this->get_columns(),
			array(),
			$this->get_sortable_columns(),
			$this->get_default_primary_column_name(),
		);

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total_items / $per_page ),
			)
		);
	}
}
