<?php
/**
 * PrayBox Admin class
 *
 * @package - Wp_Prayboxplus_Admin
 *
 * @class - Wp_Prayboxplus_Admin
 **/

defined( 'ABSPATH' ) || die( 'Silence ' );

/**
 *
 * Class Wp_Prayboxplus_Admin
 *
 * @since 1.0.0
 **/
class Wp_Prayboxplus_Admin {
	/**
	 * msg
	 */
	public $msg;
	/**
	 * Error
	 */
	public $err;

	/**
	 * Contruct function for class
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		global $wpdb;

		add_action( 'admin_enqueue_scripts', array( &$this, 'admin_praybox_assets' ) );
		add_action( 'wp_ajax_pb_remove_reqs', array( &$this, 'pb_remove_reqs_callback' ) );
		add_action( 'admin_init', array( &$this, 'praybox_save_action' ) );

		// add_action( 'admin_init', array( &$this, 'praybox_plus_updater' ) );
	}

	/**
	 *
	 *
	 */
	public function admin_praybox_assets() {
		wp_register_style( 'pbx-admin', esc_url( PBX_URL . 'assets/css/pbx-admin.css' ), array(), PBX_VER );
		wp_enqueue_style( 'pbx-admin' );

		wp_enqueue_script( 'praybox_admin', esc_url( PBX_URL . 'assets/js/jquery.pbx_admin.js' ), array(), PBX_VER );
	}

	/**
	 *
	 *
	 */
	public function praybox_plus_updater() {
		// To support auto-updates, this needs to run during the wp_version_check cron job for privileged users.
		$doing_cron = defined( 'DOING_CRON' ) && DOING_CRON;
		if ( ! current_user_can( 'manage_options' ) && ! $doing_cron ) {
			return;
		}

		// retrieve our license key from the DB
		$license_key = trim( get_option( 'praybox_plus_license_key' ) );

		// setup the updater
		$edd_updater = new EDD_SL_Plugin_Updater(
			PBX_STORE_URL,
			__FILE__,
			array(
				'version'   => urlencode( PBX_PLUGIN_VERSION ),
				'license'   => urlencode( $license_key ),
				'item_id'   => urlencode( PBX_PLUGIN_ID ),
				'item_name' => urlencode( PBX_PLUGIN_NAME ),
				'url'       => urlencode( home_url() ),
				'author'    => urlencode( PBX_PLUGIN_AUTHOR ),
				'beta'      => false,
			)
		);
	}

	/**
	 *
	 *
	 */
	public function pb_remove_reqs_callback() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
		}

		$req_list = $_POST['req_list'];
		if ( ! empty( $req_list ) ) {
			$reqs = explode( ',', $req_list );
			$reqs = array_filter( $reqs );
			$reqs = array_map( 'intval', $reqs );
			$reqs = array_unique( $reqs );
		}

		$xx = 0;
		if ( ! empty( $reqs ) ) {
			foreach ( $reqs as $req ) {
				$wpdb->delete( $wpdb->prefix . 'pb_requests', array( 'ID' => (int) $req ) );
				$xx++;
			}
		}
		echo $xx;
		die();
	}

	/**
	 *
	 *
	 */
	public function pb_bannedips_page() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
		}
		$err = '';
		$msg = '';
		if ( isset( $_POST['action'] ) && $_POST['action'] == 'unban_ip' ) {
			$id = trim( sanitize_text_field( wp_unslash( $_POST['banned_id'] ) ) );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . "pb_banned_ips WHERE id='" . esc_attr( $id ) . "'" );
			$msg = esc_attr__( 'IP Address Unbanned.', 'rs-praybox' );
		}

		$bannedips = $wpdb->get_results( 'SELECT id,ip_address,banned_date,reason FROM ' . $wpdb->prefix . 'pb_banned_ips ORDER BY banned_date DESC' );

		require_once __DIR__ . '/templates/admin/pb_bannedips_page.php';

		Wp_Prayboxplus::praybox_page_footer();
	}

	/**
	 *
	 *
	 */
	public function pb_license_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
		}

		$license = get_option( 'praybox_plus_license_key' );
		$status  = get_option( 'praybox_plus_license_status' );

		require_once __DIR__ . '/templates/admin/pb_license_page.php';

		Wp_Prayboxplus::praybox_page_footer();
	}

	/**
	 *
	 *
	 */
	public function pb_praise_report_page() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'show_praise_report' ) {
			$req_id = (int) trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$wpdb->insert( $wpdb->prefix . 'pb_praise_reports', array( 'req_id' => $req_id ) );
			$this->msg = 'Praise report marked';
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'dont_show_praise_report' ) {
			$req_id = (int) trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_praise_reports WHERE req_id=' . (int) $req_id );
			$this->msg = 'Praise report unmarked';
		}

		$msg = $this->msg;
		$err = $this->err;

		require_once __DIR__ . '/templates/admin/pb_praise_report_page.php';

		Wp_Prayboxplus::praybox_page_footer();
	}


	/**
	 * Admin_init
	 */
	public function praybox_save_action() {
		global $wpdb;

		$msg = '';
		$err = '';
		if ( isset( $_POST['action'] ) && $_POST['action'] == 'edit_request_exec' && wp_verify_nonce( $_REQUEST['_wpnonce'], 'wppb-settings' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
			}

			$req_id = ( isset( $_POST['pb_request_id'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) ) : 0 );

			$arr               = array();
			$arr['first_name'] = trim( sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) );
			$arr['last_name']  = trim( sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) );
			$arr['email']      = trim( sanitize_text_field( wp_unslash( $_POST['email'] ) ) );
			$arr['title']      = trim( sanitize_text_field( wp_unslash( $_POST['title'] ) ) );
			$arr['body']       = trim( sanitize_textarea_field( wp_unslash( $_POST['body'] ) ) );
			$arr['country']    = trim( sanitize_text_field( wp_unslash( $_POST['country'] ) ) );
			$arr['state']      = trim( sanitize_text_field( wp_unslash( $_POST['state'] ) ) );
			$arr['zip']        = trim( sanitize_text_field( wp_unslash( $_POST['zip'] ) ) );
			$arr['city']       = trim( sanitize_text_field( wp_unslash( $_POST['city'] ) ) );
			$arr['address']    = trim( sanitize_text_field( wp_unslash( $_POST['address'] ) ) );
			$arr['cat_id']     = trim( sanitize_text_field( wp_unslash( $_POST['cat_id'] ) ) );
			$arr['googlevars'] = trim( sanitize_text_field( wp_unslash( $_POST['my_location_zoomlatLng'] ) ) );

			if ( isset( $_POST['pbx_closed'] ) && $_POST['pbx_closed'] == 'on' ) {
				$arr['closed']         = current_time( 'timestamp' );
				$arr['active']         = 2;
				$arr['closed_comment'] = ( isset( $_POST['pbx_closed_comment'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['pbx_closed_comment'] ) ) ) : '' );
			}

			if ( empty( $req_id ) ) {
				$arr['authcode']   = rand_chars();
				$arr['ip_address'] = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
				$arr['active']     = ( ! empty( $arr['active'] ) ? $arr['active'] : ( pb_get_option( 'pb_admin_moderation' ) == 1 ? 0 : 1 ) );
				$arr['submitted']  = current_time( 'timestamp' );
				$wpdb->insert( $wpdb->prefix . 'pb_requests', $arr );
				$msg = __( 'Request Successfully Added.', 'rs-praybox' );
			} else {
				$wpdb->update( $wpdb->prefix . 'pb_requests', $arr, array( 'id' => $req_id ) );
				$msg = __( 'Request Successfully Edited.', 'rs-praybox' );
			}
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'remove_request' ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
			}
			$req_id = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_requests WHERE id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_prayedfor WHERE request_id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_praise_reports WHERE req_id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_flags WHERE request_id=' . (int) $req_id );

			$msg = __( 'Request Removed.', 'rs-praybox' );
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'close_request' ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
			}
			$req_id   = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$time_now = time();
			$wpdb->update(
				$wpdb->prefix . 'pb_requests',
				array(
					'closed'         => $time_now,
					'closed_comment' => 'closed by administrator.',
					'active'         => 2,
				),
				array( 'id' => $req_id )
			);

			$msg = __( 'Request Closed.', 'rs-praybox' );
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'remove_ban' ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
			}
			$req_id   = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$ip       = trim( sanitize_text_field( wp_unslash( $_POST['pb_ip_address'] ) ) );
			$time_now = time();
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_requests WHERE id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_flags WHERE request_id=' . (int) $req_id );
			$wpdb->insert(
				$wpdb->prefix . 'pb_banned_ips',
				array(
					'ip_address'  => $ip,
					'banned_date' => $time_now,
					'reason'      => 'request flagged as inappropriate',
				)
			);
			$msg = __( 'Request Removed and IP Address Banned.', 'rs-praybox' );
		}

		$this->msg = $msg;
		$this->err = $err;
	}
	/**
	 * Function.
	 */
	public function pb_request_list_active_page() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
		}

		$msg = $this->msg;
		$err = $this->err;
		require_once __DIR__ . '/templates/admin/pb_request_list_active_page.php';

		Wp_Prayboxplus::praybox_page_footer();
	}

	/**
	 * Function.
	 */
	public function pb_request_list_archived_page() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
		}

		require_once __DIR__ . '/templates/admin/pb_request_list_archived_page.php';

		Wp_Prayboxplus::praybox_page_footer();
	}

	/**
	 *
	 *
	 */
	public function pb_request_list_closed_page() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'remove_request' ) {
			$req_id = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_requests WHERE id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_prayedfor WHERE request_id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_praise_reports WHERE req_id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_flags WHERE request_id=' . (int) $req_id );
			$msg = __( 'Request Removed.', 'rs-praybox' );
		}
		if ( isset( $_POST['action'] ) && $_POST['action'] == 'reopen_request' ) {
			$req_id   = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$time_now = time();
			$wpdb->update(
				$wpdb->prefix . 'pb_requests',
				array(
					'closed'         => 0,
					'closed_comment' => '',
					'active'         => 1,
				),
				array( 'id' => $req_id )
			);
			$msg = __( 'Request Reopened.', 'rs-praybox' );
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'archive_request' ) {
			$req_id = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$wpdb->update( $wpdb->prefix . 'pb_requests', array( 'active' => 3 ), array( 'id' => $req_id ) );
			$msg = __( 'Request Archived.', 'rs-praybox' );
		}

		require_once __DIR__ . '/templates/admin/pb_request_list_closed_page.php';

		Wp_Prayboxplus::praybox_page_footer();
	}

	/**
	 *
	 *
	 */
	public function pb_request_list_flagged_page() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
		}

		$msg = '';
		$err = '';
		if ( isset( $_POST['action'] ) && $_POST['action'] == 'remove_request' ) {
			$req_id = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_requests WHERE id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_prayedfor WHERE request_id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_praise_reports WHERE req_id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_flags WHERE request_id=' . (int) $req_id );
			$msg = __( 'Request Removed.', 'rs-praybox' );
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'clear_flags' ) {
			$req_id = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_flags WHERE request_id=' . (int) $req_id );
			$msg = __( 'Flags Cleared.', 'rs-praybox' );
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'remove_ban' ) {
			$req_id   = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$ip       = trim( sanitize_text_field( wp_unslash( $_POST['pb_ip_address'] ) ) );
			$time_now = time();
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_requests WHERE id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_flags WHERE request_id=' . (int) $req_id );
			$wpdb->insert(
				$wpdb->prefix . 'pb_banned_ips',
				array(
					'ip_address'  => $ip,
					'banned_date' => $time_now,
					'reason'      => 'request flagged as inappropriate',
				)
			);
			$msg = __( 'Request Removed and IP Address Banned.', 'rs-praybox' );
		}
		$flags = $wpdb->get_results( 'SELECT request_id FROM ' . $wpdb->prefix . 'pb_flags GROUP BY request_id' );

		require_once __DIR__ . '/templates/admin/pb_request_list_flagged_page.php';

		Wp_Prayboxplus::praybox_page_footer();
	}

	/**
	 *
	 *
	 */
	public function pb_request_list_pending_page() {
		global $wpdb;

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'approve_request' ) {
			$req_id = $_POST['pb_request_id'];
			$wpdb->update( $wpdb->prefix . 'pb_requests', array( 'active' => 1 ), array( 'id' => $req_id ) );
			$msg = __( 'Request Approved.', 'rs-praybox' );
		}

		$msg = '';
		$err = '';
		if ( isset( $_POST['action'] ) && $_POST['action'] == 'edit_request_exec' ) {
			$req_id            = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$arr               = array();
			$arr['first_name'] = trim( sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) );
			$arr['last_name']  = trim( sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) );
			$arr['email']      = trim( sanitize_text_field( wp_unslash( $_POST['email'] ) ) );
			$arr['title']      = trim( sanitize_text_field( wp_unslash( $_POST['title'] ) ) );
			$arr['body']       = trim( sanitize_textarea_field( wp_unslash( $_POST['body'] ) ) );
			$arr['country']    = trim( sanitize_text_field( wp_unslash( $_POST['country'] ) ) );
			$arr['state']      = trim( sanitize_text_field( wp_unslash( $_POST['state'] ) ) );
			$arr['zip']        = trim( sanitize_text_field( wp_unslash( $_POST['zip'] ) ) );
			$arr['city']       = trim( sanitize_text_field( wp_unslash( $_POST['city'] ) ) );
			$arr['address']    = trim( sanitize_text_field( wp_unslash( $_POST['address'] ) ) );
			$arr['cat_id']     = trim( sanitize_text_field( wp_unslash( $_POST['cat_id'] ) ) );
			$arr['googlevars'] = trim( sanitize_text_field( wp_unslash( $_POST['googlevars'] ) ) );

			$wpdb->update( $wpdb->prefix . 'pb_requests', $arr, array( 'id' => $req_id ) );
			$msg = __( 'Request Successfully Edited.', 'rs-praybox' );
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'remove_request' ) {
			$req_id = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_requests WHERE id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_prayedfor WHERE request_id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_praise_reports WHERE req_id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_flags WHERE request_id=' . (int) $req_id );
			$msg = __( 'Request Removed.', 'rs-praybox' );
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'remove_ban' ) {
			$req_id   = $_POST['pb_request_id'];
			$ip       = $_POST['pb_ip_address'];
			$time_now = time();
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_requests WHERE id=' . (int) $req_id );
			$wpdb->query( 'DELETE FROM ' . $wpdb->prefix . 'pb_flags WHERE request_id=' . (int) $req_id );
			$wpdb->insert(
				$wpdb->prefix . 'pb_banned_ips',
				array(
					'ip_address'  => $ip,
					'banned_date' => $time_now,
					'reason'      => 'request flagged as inappropriate',
				)
			);
			$msg = __( 'Request Removed and IP Address Banned.', 'rs-praybox' );
		}

		require_once __DIR__ . '/templates/admin/pb_request_list_pending_page.php';

		Wp_Prayboxplus::praybox_page_footer();
	}
	// =========================================
	/**
	 * Function.
	 */
	public function pb_iconpicker() {
		$url = '';
		require_once __DIR__ . '/templates/admin/pb_iconpicker.php';
		return $html;
	}

	/**
	 * Function.
	 */
	public function pb_map_categories_page() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Sorry, but you have no permissions to change settings.' ) );
		}

		/**
		 * delete and edit here
		 */
		$id      = 0;
		$error   = '';
		$result1 = '';
		if ( isset( $_REQUEST['call2'] ) && $_REQUEST['call2'] == 'delete' ) {
			$id = (int) trim( sanitize_text_field( wp_unslash( $_REQUEST['id'] ) ) );
			$wpdb->query( 'DELETE FROM `' . $wpdb->prefix . 'pb_category' . '` WHERE `id` = ' . (int) $id );
			$msg = __( 'Record has been deleted', 'rs-praybox' );
		}

		if ( isset( $_REQUEST['id'] ) && ! empty( $_REQUEST['id'] ) ) {
			$id           = (int) trim( sanitize_text_field( wp_unslash( $_REQUEST['id'] ) ) );
			$edit_results = $wpdb->get_row( 'SELECT * FROM `' . $wpdb->prefix . 'pb_category' . '` WHERE `id` = ' . (int) $id . ' LIMIT 1 ' );
		}

		if ( isset( $_POST['call'] ) && $_POST['call'] == 'save' ) {
			check_admin_referer( 'add-pb' );

			$pb                 = array();
			$pb['cat_name']     = ( isset( $_POST['cat_name'] ) ? trim( esc_attr( stripslashes( $_POST['cat_name'] ) ) ) : '' );
			$pb['cat_icon_txt'] = ( isset( $_POST['cat_icon_txt'] ) ? trim( esc_attr( stripslashes( $_POST['cat_icon_txt'] ) ) ) : '' );

			// ~~ Album cover art ~~ //
			$permitted_image = array( 'image/gif', 'image/jpeg', 'image/pjpeg', 'image/png' );
			if ( empty( $pb['cat_icon_txt'] ) && ! empty( $_FILES['cat_icon_file'] ) && ! empty( $_FILES['cat_icon_file']['name'] ) ) {
				if ( $_FILES['cat_icon_file']['error'] == 0 ) {
					if ( ! in_array( $_FILES['cat_icon_file']['type'], $permitted_image ) || $_FILES['cat_icon_file']['size'] < 10 ) {
						$error = sprintf( __( 'Invalid file type %s or empty file', 'wppam_lang' ), $_FILES['cat_icon_file']['type'] );
					} else {
						$ext           = explode( '.', $_FILES['cat_icon_file']['name'] );
						$ext           = array_pop( $ext );
						$filename_new  = sanitize_title( $pb['cat_name'] );
						$filename_new .= '.' . $ext;

						$filename_new = wp_unique_filename( PBX_DIR . 'assets/images/icons/', $filename_new, null );
						move_uploaded_file( $_FILES['cat_icon_file']['tmp_name'], PBX_DIR . 'assets/images/icons/' . $filename_new );
						$pb['cat_icon_txt'] = PBX_URL . 'assets/images/icons/' . $filename_new;
					}
				} else {
					$error = sprintf( __( 'File Upload Error: %s', 'wppam_lang' ), $_FILES['cat_icon_file']['error'] );
				}
			}

			$id = (int) trim( sanitize_text_field( wp_unslash( $_POST['id'] ) ) );
			if ( $id > 0 ) {
				if ( empty( $pb['cat_icon_txt'] ) && ! empty( $edit_results->cat_icon_txt ) ) {
					$pb['cat_icon_txt'] = $edit_results->cat_icon_txt;
				}

				$wpdb->update( $wpdb->prefix . 'pb_category', $pb, array( 'id' => $id ) );
				$msg          = __( 'Category has been updated' );
				$pb           = array();
				$edit_results = null;
			} else {
				$wpdb->insert( $wpdb->prefix . 'pb_category', $pb );
				$result1 = __( 'Category has been added' );
				$pb      = array();
			}
		}
		$results = $wpdb->get_results( 'SELECT * FROM `' . $wpdb->prefix . 'pb_category' . '` WHERE 1 ORDER BY `cat_name`, `id`' );

		require_once __DIR__ . '/templates/admin/pb_cats.php';
		Wp_Prayboxplus::praybox_page_footer();
	}

	/**
	 * Function.
	 */
	public function get_category_dropdown( $selected = '' ) {
		global $wpdb;
		$results = $wpdb->get_results( 'SELECT * FROM `' . $wpdb->prefix . 'pb_category' . '` WHERE 1 ORDER BY `cat_name`, `id`' );

		$html = '';
		foreach ( $results as $result ) {
			$html .= '<option value="' . $result->id . '" ' . selected( $selected, $result->id, false ) . '>' . $result->cat_name . '</option>' . "\n";
		}
		return $html;
	}

	// =================================

	/**
	 *
	 *
	 */
	public function pb_settings_page() {

		$real_file = PBX_DIR . 'assets/css/common.css';
		$map_file  = PBX_DIR . 'assets/css/map.json';
		if ( isset( $_POST['call'] ) && $_POST['call'] == 'save' ) {

			$pb_options                            = pb_get_options();
			$pb_options['pb_management_page']      = ( isset( $_POST['pb_management_page'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pb_management_page'] ) ) ) : '' );
			$pb_options['pb_listings_page']        = ( isset( $_POST['pb_listings_page'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pb_listings_page'] ) ) ) : '' );
			$pb_options['pb_google_maps']          = ( isset( $_POST['pb_google_maps'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pb_google_maps'] ) ) ) : '' );
			$pb_options['pb_flag_threshhold']      = ( isset( $_POST['pb_flag_threshhold'] ) ? (int) trim( sanitize_text_field( wp_unslash( $_POST['pb_flag_threshhold'] ) ) ) : 0 );
			$pb_options['pb_limit_chars']          = ( isset( $_POST['pb_limit_chars'] ) ? (int) trim( sanitize_text_field( wp_unslash( $_POST['pb_limit_chars'] ) ) ) : 0 );
			$pb_options['pb_request_form_intro']   = ( isset( $_POST['pb_request_form_intro'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['pb_request_form_intro'] ) ) ) : '' );
			$pb_options['pb_request_list_intro']   = ( isset( $_POST['pb_request_list_intro'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['pb_request_list_intro'] ) ) ) : '' );
			$pb_options['pb_daily_email_disabled'] = ( isset( $_POST['pb_daily_email_disabled'] ) && trim( $_POST['pb_daily_email_disabled'] ) == 1 ? 1 : 0 );
			$pb_options['pb_email_subject']        = ( isset( $_POST['pb_email_subject'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pb_email_subject'] ) ) ) : '' );
			$pb_options['pb_reply_to_email']       = ( isset( $_POST['pb_reply_to_email'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pb_reply_to_email'] ) ) ) : '' );
			$pb_options['pb_email_prefix']         = ( isset( $_POST['pb_email_prefix'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['pb_email_prefix'] ) ) ) : '' );
			$pb_options['pb_email_suffix']         = ( isset( $_POST['pb_email_suffix'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['pb_email_suffix'] ) ) ) : '' );
			$pb_options['pb_send_notify_hours']    = ( isset( $_POST['pb_send_notify_hours'] ) ? (int) trim( sanitize_text_field( wp_unslash( $_POST['pb_send_notify_hours'] ) ) ) : 0 );
			$pb_options['pb_send_notify_email']    = ( isset( $_POST['pb_send_notify_email'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pb_send_notify_email'] ) ) ) : '' );
			$pb_options['pb_admin_moderation']     = ( isset( $_POST['pb_admin_moderation'] ) && trim( $_POST['pb_admin_moderation'] ) == 1 ? 1 : 0 );
			$pb_options['pb_timeframe_display']    = ( isset( $_POST['pb_timeframe_display'] ) ? (int) trim( sanitize_text_field( wp_unslash( $_POST['pb_timeframe_display'] ) ) ) : 0 );
			$pb_options['pb_admin_notify_email']   = ( isset( $_POST['pb_admin_notify_email'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pb_admin_notify_email'] ) ) ) : '' );
			$pb_options['pb_page_display']         = ( isset( $_POST['pb_page_display'] ) ? (int) trim( sanitize_text_field( wp_unslash( $_POST['pb_page_display'] ) ) ) : 0 );
			$pb_options['pb_turing_test_question'] = ( isset( $_POST['pb_turing_test_question'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pb_turing_test_question'] ) ) ) : '' );
			$pb_options['pb_turing_test_answer']   = ( isset( $_POST['pb_turing_test_answer'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pb_turing_test_answer'] ) ) ) : '' );
			$pb_options['pb_send_notify_checkbox'] = '0';

			$pb_options = apply_filters( 'pb_settings_page', $pb_options );
			update_option( 'pb_option', $pb_options );
			pb_delete_options_cache();

			// -- CSS.
			$pbx_customcss = ( isset( $_POST['newcontent'] ) ? trim( stripslashes( $_POST['newcontent'] ) ) : '' );
			if ( ! empty( $pbx_customcss ) ) {
				$pbx_customcss = esc_html( $pbx_customcss );
				$pbx_customcss = @html_entity_decode( $pbx_customcss, ENT_QUOTES, get_option( 'blog_charset' ) );
			}

			if (
				 ( file_exists( $real_file ) && is_writeable( $real_file ) ) ||
				 ( file_exists( dirname( $real_file ) ) && is_writeable( dirname( $real_file ) ) )
			) {
				$f = fopen( $real_file, 'w+' );
				fwrite( $f, $pbx_customcss );
				fclose( $f );
			}

			// -- Maps.
			$pbx_maps_json = ( isset( $_POST['maps_json'] ) ? trim( stripslashes( $_POST['maps_json'] ) ) : '' );
			if ( ! empty( $pbx_maps_json ) ) {
				$pbx_maps_json = esc_html( $pbx_maps_json );
				$pbx_maps_json = @html_entity_decode( $pbx_maps_json, ENT_QUOTES, get_option( 'blog_charset' ) );
			}

			if (
				 ( file_exists( $map_file ) && is_writeable( $map_file ) ) ||
				 ( file_exists( dirname( $map_file ) ) && is_writeable( dirname( $map_file ) ) )
			) {
				$f = fopen( $map_file, 'w+' );
				fwrite( $f, $pbx_maps_json );
				fclose( $f );
			}

			$msg = __( 'Settings saved.', 'rs-praybox' );
		}
		$css_content = file_get_contents( $real_file );
		$map_content = file_get_contents( $map_file );
		$pb_options  = pb_get_options();
		require_once __DIR__ . '/templates/admin/pb_settings_page.php';

		Wp_Prayboxplus::praybox_page_footer();
	}
}
