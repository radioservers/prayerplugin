<?php
/**
 * PrayBox Main class
 *
 * @package - Wp_Prayboxplus
 *
 * @class - Wp_Prayboxplus
 **/

defined( 'ABSPATH' ) || die( 'Silence ' );

/**
 *
 * Class Wp_Prayboxplus
 *
 * @since 1.0.0
 **/
class Wp_Prayboxplus {
	/**
	 * Instance of the class
	 *
	 * @since 1.0.0
	 *
	 * @var object
	 */
	protected static $instance = null;

	/**
	 * Admin section initialization
	 *
	 * @since 1.0.0
	 *
	 * @var object
	 */
	public $admin;

	/**
	 * Front end initialization
	 *
	 * @since 1.0.0
	 *
	 * @var object
	 */
	public $front;

	/**
	 * Returning single instance of the class
	 *
	 * @since 1.0.0
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Cloning is forbidden.
	 *
	 * @since 1.0.0
	 */
	public function __clone() {
		wc_doing_it_wrong( __FUNCTION__, __( 'Cloning is forbidden.', 'woocommerce' ), '2.1' );
	}

	/**
	 * Unserializing instances of this class is forbidden.
	 *
	 * @since 1.0.0
	 */
	public function __wakeup() {
		wc_doing_it_wrong( __FUNCTION__, __( 'Unserializing instances of this class is forbidden.', 'woocommerce' ), '2.1' );
	}

	/**
	 * Contruct function for class
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		global $wpdb;
		global $gd_pb_db_version;
		$gd_pb_db_version = '1.0';

		define( 'PBX_DIR', plugin_dir_path( PBX_FILE ) );
		define( 'PBX_URL', esc_url( plugins_url( '', PBX_FILE ) ) . '/' );

		define( 'PBX_VER', '1.0.1' );
		define( 'PBX_DEBUG', false );

		define( 'PBX_ADMIN_PER_PAGE', 50 );
		define( 'PBX_FRONT_PER_PAGE', 30 );

		define( 'PBX_AITWEETS_TABLE', $wpdb->prefix . 'twbot_aitweets' );

		define( 'PBX_STORE_URL', 'http://radioservers.com/store' );
		define( 'PBX_PLUGIN_ID', 11 );
		define( 'PBX_PLUGIN_NAME', '' );
		define( 'PBX_PLUGIN_VERSION', PBX_VER );
		define( 'PBX_PLUGIN_AUTHOR', 'Radioservers' );

		register_activation_hook( PBX_FILE, array( &$this, 'praybox_activate' ) );
		register_deactivation_hook( PBX_FILE, array( &$this, 'praybox_deactivate' ) );

		add_action( 'admin_menu', array( &$this, 'praybox_options_page' ) );
		add_action( 'init', array( &$this, 'praybox_session_start' ), 0 );
		add_filter( 'plugin_action_links', array( &$this, 'praybox_plugin_actions' ), 10, 2 );
		$this->include_files();
	}

	/**
	 * Function.
	 */
	public function praybox_session_start() {
		if ( ! session_id() && ! headers_sent() ) {
			session_start();
		}
	}

	/**
	 *
	 */
	public function include_files() {
		if ( ! class_exists( 'EDD_SL_Plugin_Updater' ) ) {
			include dirname( __FILE__ ) . '/EDD_SL_Plugin_Updater.php';
		}

		include __DIR__ . '/functions.php';
		include __DIR__ . '/class-wp-prayboxplus-admin.php';
		include __DIR__ . '/class-wp-prayboxplus-front.php';

		$this->admin = new Wp_Prayboxplus_Admin();
		$this->front = new Wp_Prayboxplus_Front();
	}

	/**
	 *
	 *
	 */
	public function praybox_activate() {
		global $wpdb;
		global $gd_pb_db_version;
		$date_now = time();

		require_once ABSPATH . 'wp-admin/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$table_name = $wpdb->prefix . 'pb_requests';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) != $table_name ) {
			dbDelta(
				'CREATE TABLE ' . $table_name . " (
				`id` mediumint(9) NOT NULL AUTO_INCREMENT,
				`first_name` VARCHAR(64) NOT NULL,
				`last_name` VARCHAR(64) NOT NULL,
				`anon` tinyint(1) NOT NULL,
				`email` VARCHAR(100) NOT NULL,
				`authcode` VARCHAR(12) NOT NULL,
				`submitted` bigint(11) DEFAULT '0' NOT NULL,
				`closed` bigint(11) DEFAULT '0' NOT NULL,
				`closed_comment` text NOT NULL,
				`title` VARCHAR(64) NOT NULL,
				`body` text NOT NULL,
				`notify` tinyint(1) DEFAULT '1' NOT NULL,
				`ip_address` VARCHAR(15) NOT NULL,
				`country` VARCHAR(30) NOT NULL,
				`state` VARCHAR(30) NOT NULL,
				`zip` VARCHAR(15) NOT NULL,
				`city` VARCHAR(40) NOT NULL,
				`address` VARCHAR(200) NOT NULL,
				`cat_id` int(11) NOT NULL default 0,
				`googlevars` varchar(255) NOT NULL default '',
				`active` tinyint(1) DEFAULT '1' NOT NULL,
				UNIQUE KEY id (id)
				) ENGINE=MyISAM " . $charset_collate . '; '
			);

			$wpdb->insert(
				$wpdb->prefix . 'pb_requests',
				array(
					'first_name' => 'John',
					'last_name'  => 'Doe',
					'anon'       => 1,
					'email'      => 'test@test.com',
					'authcode'   => '000000',
					'submitted'  => $date_now,
					'closed'     => 1,
					'title'      => 'Please Pray For Me',
					'body'       => 'Please pray for me.',
					'notify'     => 0,
					'ip_address' => '0.0.0.0',
					'country'    => 'US',
					'state'      => 'WA',
					'zip'        => '29210',
					'city'       => 'Las Vegas',
					'address'    => '',
					'cat_id'     => '',
					'googlevars' => '',
					'active'     => 1,
				)
			);
		}

		$table_name = $wpdb->prefix . 'pb_prayedfor';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) != $table_name ) {
			dbDelta(
				'CREATE TABLE ' . $table_name . " (
				`id` mediumint(9) NOT NULL AUTO_INCREMENT,
				`request_id` mediumint(9) DEFAULT '0' NOT NULL,
				`prayedfor_date` bigint(11) DEFAULT '0' NOT NULL,
				`ip_address` VARCHAR(15) NOT NULL,
				UNIQUE KEY id (id)
				) ENGINE=MyISAM " . $charset_collate . '; '
			);

			$wpdb->insert(
				$wpdb->prefix . 'pb_prayedfor',
				array(
					'request_id'     => 1,
					'prayedfor_date' => $date_now,
					'ip_address'     => '0.0.0.0',
				)
			);
		}

		$table_name = $wpdb->prefix . 'pb_flags';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) != $table_name ) {
			dbDelta(
				'CREATE TABLE ' . $table_name . " (
				`id` mediumint(9) NOT NULL AUTO_INCREMENT,
				`request_id` mediumint(9) NOT NULL,
				`ip_address` VARCHAR(15) NOT NULL,
				`flagged_date` bigint(11) DEFAULT '0' NOT NULL,
				UNIQUE KEY id (id)
				) ENGINE=MyISAM " . $charset_collate . '; '
			);

			$wpdb->insert(
				$wpdb->prefix . 'pb_flags',
				array(
					'request_id'   => 1,
					'ip_address'   => '0.0.0.0',
					'flagged_date' => $date_now,
				)
			);
		}

		$table_name = $wpdb->prefix . 'pb_banned_ips';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) != $table_name ) {
			dbDelta(
				'CREATE TABLE ' . $table_name . " (
				`id` mediumint(9) NOT NULL AUTO_INCREMENT,
				`ip_address` VARCHAR(15) NOT NULL,
				`banned_date` bigint(11) DEFAULT '0' NOT NULL,
				`reason` VARCHAR(64) NOT NULL,
				UNIQUE KEY id (id)
				) ENGINE=MyISAM " . $charset_collate . '; '
			);

			$wpdb->insert(
				$wpdb->prefix . 'pb_banned_ips',
				array(
					'ip_address'  => '0.0.0.0',
					'banned_date' => $date_now,
					'reason'      => 'an example of a banned ip listing',
				)
			);
		}

		$table_name = $wpdb->prefix . 'pb_praise_reports';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) != $table_name ) {
			dbDelta(
				'CREATE TABLE ' . $table_name . ' (
				`req_id` mediumint(9) NOT NULL
				) ENGINE=MyISAM ' . $charset_collate . '; '
			);
		}

		$table_name = $wpdb->prefix . 'pb_category';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) != $table_name ) {
			dbDelta(
				'CREATE TABLE `' . $table_name . "` (
				`id` int(11) NOT NULL auto_increment,
				`cat_name`  varchar(255) default '',
				`cat_icon_txt`  varchar(255) default '',
				UNIQUE KEY `id` (`id`),
				KEY `k_cat_name` (`cat_name`)
				) ENGINE=MyISAM " . $charset_collate . '; '
			);
		}
		add_option( 'gd_pb_db_version', $gd_pb_db_version );

		pb_add_options();
		setup_pb_crons();
	}

	/**
	 *
	 *
	 */
	public function praybox_deactivate() {
		deactivate_pb_crons();
	}

	/**
	 * Plugin panel footer info
	 *
	 * @since 1.0.0
	 */
	public static function praybox_footer() {
		$plugin_data = get_plugin_data( PBX_FILE );
		printf( '%1$s plugin | Version %2$s | by %3$s<br />', wp_kses_post( $plugin_data['Title'] ), wp_kses_post( $plugin_data['Version'] ), wp_kses_post( $plugin_data['Author'] ) );
	}

	/**
	 * Plugin panel footer
	 *
	 * @since 1.0.0
	 */
	public static function praybox_page_footer() {
		echo '<br/><div id="page_footer" class="postbox" style="text-align:center;padding:10px;clear:both"><em>';
		self::praybox_footer();
		echo '</em></div>';
	}

	/**
	 * Plugin page action links
	 *
	 * @since 1.0.0
	 * @param array  $links - links.
	 * @param string $file - file name.
	 *
	 * @return array
	 *
	 * @since 1.0.0
	 */
	public function praybox_plugin_actions( $links, $file ) {
		if ( strpos( $file, basename( PBX_FILE ) ) !== false ) {
			$link = '<a href="' . admin_url( 'admin.php?page=pb_settings' ) . '">' . __( 'Settings', 'rs-praybox' ) . '</a>';
			array_unshift( $links, $link );
		}
		return $links;
	}

	/**
	 * Plugin menu links
	 *
	 * @since 1.0.0
	 */
	public function praybox_options_page() {
		/**
		 *
		 * $status = get_option( 'praybox_plus_license_status' );
		 * if ( ( $status !== false && $status == 'valid' ) ) {
		 * 	add_menu_page( 'RS-PrayBox+', 'RS-PrayBox+', 'manage_options', 'pb_settings', array( $this->admin, 'pb_settings_page' ), esc_url( PBX_URL . '/assets/images/favicon.png' ) );
		 * } else {
		 * 	add_menu_page( 'RS-PrayBox+', 'RS-PrayBox+', 'manage_options', 'praybox_plus_license', array( $this->admin, 'pb_license_page' ), esc_url( PBX_URL . '/assets/images/favicon.png' ) );
		 * }
		 */

		add_menu_page( 'RS-PrayBox+', 'RS-PrayBox+', 'manage_options', 'pb_settings', array( $this->admin, 'pb_settings_page' ), esc_url( PBX_URL . '/assets/images/favicon.png' ) );

		if ( pb_get_option( 'pb_admin_moderation' ) == 1 ) {
			add_submenu_page( 'pb_settings', 'Pending Request List', 'Pending Request List', 'manage_options', 'pb_request_list_pending', array( $this->admin, 'pb_request_list_pending_page' ) );
		}

		add_submenu_page( 'pb_settings', 'Map Categories', 'Map Categories', 'manage_options', 'pb_map_categories', array( $this->admin, 'pb_map_categories_page' ) );
		add_submenu_page( 'pb_settings', 'Active Request List', 'Active Request List', 'manage_options', 'pb_request_list_active', array( $this->admin, 'pb_request_list_active_page' ) );
		add_submenu_page( 'pb_settings', 'Flagged Requests', 'Flagged Requests', 'manage_options', 'pb_request_list_flagged', array( $this->admin, 'pb_request_list_flagged_page' ) );
		add_submenu_page( 'pb_settings', 'Closed Request List', 'Closed Request List', 'manage_options', 'pb_request_list_closed', array( $this->admin, 'pb_request_list_closed_page' ) );
		add_submenu_page( 'pb_settings', 'Archived Request List', 'Archived Request List', 'manage_options', 'pb_request_list_archived', array( $this->admin, 'pb_request_list_archived_page' ) );
		add_submenu_page( 'pb_settings', 'Praise Reports', 'Praise Reports', 'manage_options', 'pb_praise_reports', array( $this->admin, 'pb_praise_report_page' ) );
		add_submenu_page( 'pb_settings', 'Banned IPs', 'Banned IPs', 'manage_options', 'pb_bannedips', array( $this->admin, 'pb_bannedips_page' ) );
		// add_submenu_page( 'pb_settings', 'RS-PrayBox+ License', 'RS-PrayBox+ License', 'manage_options', 'praybox_plus_license', array( $this->admin, 'pb_license_page' ) );
	}
}

/**
 *
 * Return class object
 */
function wp_prayboxplus() {
	return Wp_Prayboxplus::instance();
}

wp_prayboxplus();
