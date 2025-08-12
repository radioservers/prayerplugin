<?php
/**
 * PrayBox Admin class
 *
 * @package - Wp_Prayboxplus
 *
 * @class - Wp_Prayboxplus_Front
 **/

defined( 'ABSPATH' ) || die( 'Silence ' );

/**
 *
 * Class Wp_Prayboxplus_Front
 *
 * @since 1.0.0
 **/
class Wp_Prayboxplus_Front {
	/**
	 * Instance of the class
	 */

	/**
	 * Construct function for class
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		global $wpdb;

		add_action( 'wp_enqueue_scripts', array( &$this, 'public_praybox_assets' ) );

		add_shortcode( 'pb-requests', array( &$this, 'display_pb_requests' ) );
		add_shortcode( 'pb-requests-map', array( &$this, 'display_pb_requests_map' ) );
		add_shortcode( 'pb-compactview', array( &$this, 'display_pb_compactview' ) );
		add_shortcode( 'pb-expandedview', array( &$this, 'display_pb_expandedview' ) );
		add_shortcode( 'pb-praisereports', array( &$this, 'display_pb_praisereports' ) );
		add_shortcode( 'pb-numrequests', array( &$this, 'display_pb_numrequests' ) );
		add_shortcode( 'pb-numprayers', array( &$this, 'display_pb_numprayers' ) );
		add_shortcode( 'pb-forms', array( &$this, 'display_pb_forms' ) );

		add_action( 'wp_ajax_pb_pray_action', array( &$this, 'pb_ajax_pray_action' ) );
		add_action( 'wp_ajax_nopriv_pb_pray_action', array( &$this, 'pb_ajax_pray_action' ) );

		add_action( 'wp_ajax_pb_pray_details', array( &$this, 'pb_ajax_pray_details' ) );
		add_action( 'wp_ajax_nopriv_pb_pray_details', array( &$this, 'pb_ajax_pray_details' ) );
	}

	/**
	 *
	 *
	 */
	public function public_praybox_assets() {
		wp_enqueue_style( 'pbx-css', PBX_URL . 'assets/css/pbx-public.css', array(), PBX_VER );
		wp_enqueue_style( 'pbx-common-css', PBX_URL . 'assets/css/common.css', array( 'pbx-css' ), PBX_VER );
		wp_enqueue_script( 'pbx-js', PBX_URL . 'assets/js/jquery.pbx_public.js', array( 'jquery' ), PBX_VER );

		$data               = array();
		$data['ajaxurl']    = esc_url_raw( admin_url( 'admin-ajax.php' ) );
		$data['ajax_nonce'] = wp_create_nonce( 'rs-praybox' );
		$data['home_url']   = home_url();
		wp_localize_script( 'pbx-js', 'pbx_ajax_object', $data );
	}

	/**
	 * Ajax Call for Terms.
	 *
	 * @since 1.0.0
	 */
	public function pb_ajax_pray_action() {
		global $wpdb;

		$out = array();
		check_ajax_referer( 'rs-praybox', '_ajax_nonce' );

		if ( ! defined( 'DOING_AJAX' ) ) {
			define( 'DOING_AJAX', 1 );
		}

		$html = '';
		$out  = array();

		$call       = ( isset( $_POST['call'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['call'] ) ) ) : '' );
		$req_id     = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
		$time_now   = current_time( 'timestamp' );
		$ip_address = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
		$out        = array();

		if ( empty( $req_id ) ) {
			$out['msg'] = esc_attr__( 'Something went wrong, please refresh page and try again', 'rs-praybox' );
			$out['err'] = __LINE__;
			header( 'Content-Type: application/json' );
			echo wp_json_encode( $out );
			die();
		}

		if ( 'pray' === $call ) {
			$wpdb->insert(
				$wpdb->prefix . 'pb_prayedfor',
				array(
					'request_id'     => $req_id,
					'prayedfor_date' => $time_now,
					'ip_address'     => $ip_address,
				)
			);
			$out['msg']        = esc_attr__( 'Thank you for lifting up this request in prayer.', 'rs-praybox' );
			$out['prayed_num'] = howManyPrayers( $req_id );
		} elseif ( 'flag' === $call ) {
			$wpdb->insert(
				$wpdb->prefix . 'pb_flags',
				array(
					'request_id'   => $req_id,
					'flagged_date' => $time_now,
					'ip_address'   => $ip_address,
				)
			);

			if ( isIPBanned( $ip_address ) == 'pass' ) {
				$out['msg'] = esc_attr__( 'Thank you for reporting inappropriate content.', 'rs-praybox' );
			} else {
				$out['msg'] = esc_attr__( "Sorry, you're not allowed to do that." );
			}
		} else {
			$out['msg'] = esc_attr__( 'Something went wrong, please refresh page and try again', 'rs-praybox' );
			$out['err'] = __LINE__;
		}
		header( 'Content-Type: application/json' );
		echo wp_json_encode( $out );
		die();
	}

	/**
	 * Ajax to get Details
	 */
	public function pb_ajax_pray_details() {
		$out = array();

		if ( ! defined( 'DOING_AJAX' ) ) {
			define( 'DOING_AJAX', 1 );
		}

		$html = '';
		$out  = array();

		$call   = ( isset( $_POST['call'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['call'] ) ) ) : '' );
		$req_id = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
		if ( empty( $req_id ) ) {
			$out['msg'] = esc_attr__( 'Something went wrong, please refresh page and try again', 'rs-praybox' );
			$out['err'] = __LINE__;
			header( 'Content-Type: application/json' );
			echo wp_json_encode( $out );
			die();
		}

		$_GET['req'] = $req_id;
		$out['html'] = '<tr class="wppb_details_tr"><td colspan="6">' . $this->display_pb_requests_map() . '</td></tr>';
		$out['msg']  = __( 'Worked' );
		header( 'Content-Type: application/json' );
		echo wp_json_encode( $out );
		die();
	}

	/**
	 *
	 *
	 */
	public function display_pb_compactview( $atts ) {
		global $wpdb, $post;

		$page_id   = $post->ID;
		$permalink = get_permalink( pb_get_option( 'pb_listings_page' ) );

		if ( isset( $_GET['req'] ) ) {
			// VIEW DETAILS OUTPUT
			$req_id         = trim( sanitize_text_field( wp_unslash( $_GET['req'] ) ) );
			$prayer_request = $wpdb->get_row( 'SELECT first_name,last_name,anon,title,body FROM ' . $wpdb->prefix . 'pb_requests WHERE id=' . (int) $req_id );
			$first_name     = esc_attr( $prayer_request->first_name );
			$last_name      = esc_attr( $prayer_request->last_name );
			$anon           = $prayer_request->anon;
			if ( $prayer_request->title != '' ) {
				$title = esc_attr( $prayer_request->title );
			} else {
				$title = '<em>Untitled</em>';
			}
			$body = prePgphOutput( $prayer_request->body );
			if ( $anon != 1 ) {
				$display_name = $first_name . ' ' . $last_name;
			} else {
				$display_name = '<em>Anonymous</em>';
			}

			$view_details_output  = "<div id='praybox'>";
			$view_details_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
			$view_details_output .= "<div class='title'>" . esc_attr( $title ) . "<div style='clear:both;'></div></div>";
			$view_details_output .= "<table class='details'>";
			$view_details_output .= "<tr><td class='label'>Submitted By:</td><td class='content'>" . wp_kses_post( $display_name ) . '';
			$view_details_output .= "<form class='flag' method='post' action='" . esc_url( $permalink ) . "'><i class='spinner'></i><input type='hidden' name='action' value='flag_this_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' name='submit' class='flag_this_request' data-id='" . esc_attr( $req_id ) . "' value='Report Abuse' /></form>";
			$view_details_output .= '</td></tr>';
			$view_details_output .= "<tr><td class='label'>Prayer Request:</td><td class='content'>" . wp_kses_post( $body ) . '</td></tr>';
			$view_details_output .= "<tr><td class='response' colspan='2'>";
			$view_details_output .= "<form method='post' action='" . esc_url( $permalink ) . "'><i class='spinner'></i><input type='hidden' name='action' value='prayed_for' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' name='submit' class='prayed_for' data-id='" . esc_attr( $req_id ) . "' value='I Prayed For You' /></form>";
			$view_details_output .= '</td></tr>';
			$view_details_output .= '</table>';
			$view_details_output .= "<div style='clear:both;'></div></div>";
			return $view_details_output;

		} elseif ( isset( $_POST['action'] ) && $_POST['action'] == 'flag_this_request' ) {
			// PRAYED FOR INSERT SCRIPT AND CONTENT
			$req_id     = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$time_now   = current_time( 'timestamp' );
			$ip_address = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
			$wpdb->insert(
				$wpdb->prefix . 'pb_flags',
				array(
					'request_id'   => $req_id,
					'flagged_date' => $time_now,
					'ip_address'   => $ip_address,
				)
			);

			if ( isIPBanned( $ip_address ) == 'pass' ) {
				$flag_action_output  = "<div id='praybox'>";
				$flag_action_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
				$flag_action_output .= "<div class='thankyou'>Thank you for reporting inappropriate content.<div style='clear:both;'></div></div>";
				$flag_action_output .= "<div style='clear:both;'></div></div>";
			} else {
				$flag_action_output  = "<div id='praybox'>";
				$flag_action_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
				$flag_action_output .= "<div class='thankyou'>Sorry, you're not allowed to do that.<div style='clear:both;'></div></div>";
				$flag_action_output .= "<div style='clear:both;'></div></div>";
			}
			return $flag_action_output;
		} elseif ( isset( $_POST['action'] ) && $_POST['action'] == 'prayed_for' ) {
			// PRAYED FOR INSERT SCRIPT AND CONTENT
			$req_id     = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$time_now   = current_time( 'timestamp' );
			$ip_address = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
			$wpdb->insert(
				$wpdb->prefix . 'pb_prayedfor',
				array(
					'request_id'     => $req_id,
					'prayedfor_date' => $time_now,
					'ip_address'     => $ip_address,
				)
			);

			$view_details_output  = "<div id='praybox'>";
			$view_details_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
			$view_details_output .= "<div class='thankyou'>Thank you for lifting up this request in prayer.<div style='clear:both;'></div></div>";
			$view_details_output .= "<div style='clear:both;'></div></div>";

			return $view_details_output;
		} else {
			// REQUEST LIST OUTPUT CONTENT
			if ( isset( $atts['show'] ) ) {
				$show = $atts['show'];
			} else {
				$show = 10;
			}
			if ( isset( $atts['fullview'] ) ) {
				$permalink = $atts['fullview'];
				$showlink  = 1;
			} else {
				$showlink = 0;
			}
			return displayCompactRequests( $show, $permalink, $showlink );
		}
	}

	/**
	 *
	 *
	 */
	public function display_pb_expandedview( $atts ) {
		global $wpdb, $post;

		$page_id   = $post->ID;
		$permalink = get_permalink( pb_get_option( 'pb_listings_page' ) );

		$request_list_output = "<div id='praybox'>";
		$flag_action_output  = '';

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'flag_this_request' ) {
			// PRAYED FOR INSERT SCRIPT AND CONTENT
			$req_id     = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$time_now   = current_time( 'timestamp' );
			$ip_address = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
			$wpdb->insert(
				$wpdb->prefix . 'pb_flags',
				array(
					'request_id'   => $req_id,
					'flagged_date' => $time_now,
					'ip_address'   => $ip_address,
				)
			);

			if ( isIPBanned( $ip_address ) == 'pass' ) {
				// $flag_action_output.="<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
				$flag_action_output .= "<div class='thankyou'>Thank you for reporting inappropriate content.<div style='clear:both;'></div></div>";
				// $flag_action_output .= "<div style='clear:both;'></div></div>";
			} else {
				// $flag_action_output.="<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
				$flag_action_output .= "<div class='thankyou'>Sorry, you're not allowed to do that.<div style='clear:both;'></div></div>";
				// $flag_action_output .= "<div style='clear:both;'></div></div>";
			}
			$request_list_output .= $flag_action_output;
		}

		if ( isset( $_POST['action'] ) && $_POST['action'] == 'prayed_for' ) {
			// PRAYED FOR INSERT SCRIPT AND CONTENT
			$req_id     = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$time_now   = current_time( 'timestamp' );
			$ip_address = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
			$wpdb->insert(
				$wpdb->prefix . 'pb_prayedfor',
				array(
					'request_id'     => $req_id,
					'prayedfor_date' => $time_now,
					'ip_address'     => $ip_address,
				)
			);

			// $view_details_output.="<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
			$prayed_for_output   .= "<div class='thankyou'>Thank you for lifting up this request in prayer.<div style='clear:both;'></div></div>";
			$request_list_output .= $prayed_for_output;
		}

		// REQUEST LIST OUTPUT CONTENT
		if ( isset( $_GET['pg'] ) ) {
			$page = trim( sanitize_text_field( wp_unslash( $_GET['pg'] ) ) );
		} else {
			$page = 1;
		}

		$request_list_output .= displayExpandedRequests( $page, $permalink );
		$request_list_output .= "<div style='clear:both;'></div></div>";
		return $request_list_output;
	}

	/**
	 * Function.
	 */
	public function display_pb_numrequests() {
		global $wpdb;
		return $wpdb->get_var( 'SELECT count(id) as cnt FROM ' . $wpdb->prefix . 'pb_requests' );
	}

	/**
	 * Function.
	 */
	public function display_pb_numprayers() {
		global $wpdb;
		return $wpdb->get_var( 'SELECT count( id ) as cnt FROM ' . $wpdb->prefix . 'pb_prayedfor' );
	}

	/**
	 *
	 *
	 */
	public function display_pb_forms( $atts ) {
		global $wpdb;

		if ( isset( $_POST['pbx_action'] ) && $_POST['pbx_action'] == 'update_request' ) {
			// UPDATE REQUEST
			$req_id = ( isset( $_POST['req_id'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['req_id'] ) ) ) : 0 );

			$arr               = array();
			$arr['first_name'] = ( isset( $_POST['pbx_first_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_first_name'] ) ) ) : 'anon' );
			$arr['last_name']  = ( isset( $_POST['pbx_first_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_last_name'] ) ) ) : 'anon' );
			$arr['anon']       = ( isset( $_POST['pbx_anon'] ) && $_POST['pbx_anon'] == 'on' ? 1 : 0 );
			$arr['email']      = ( isset( $_POST['pbx_email'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_email'] ) ) ) : '' );
			$arr['title']      = ( isset( $_POST['pbx_title'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_title'] ) ) ) : '' );
			$arr['body']       = ( isset( $_POST['pbx_body'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['pbx_body'] ) ) ) : '' );
			$arr['notify']     = ( isset( $_POST['pbx_notify'] ) && $_POST['pbx_notify'] == 'on' ? 1 : 0 );
			$arr['country']    = ( isset( $_POST['pbx_country'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_country'] ) ) ) : '' );
			$arr['state']      = ( isset( $_POST['pbx_state'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_state'] ) ) ) : '' );
			$arr['zip']        = ( isset( $_POST['pbx_zip'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_zip'] ) ) ) : '' );
			$arr['city']       = ( isset( $_POST['pbx_city'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_city'] ) ) ) : '' );
			$arr['address']    = ( isset( $_POST['pbx_address'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_address'] ) ) ) : '' );
			$arr['cat_id']     = ( isset( $_POST['pbx_cat_id'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_cat_id'] ) ) ) : '' );
			$arr['googlevars'] = ( isset( $_POST['my_location_zoomlatLng'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['my_location_zoomlatLng'] ) ) ) : '' );

			if ( isset( $_POST['pbx_closed'] ) && $_POST['pbx_closed'] == 'on' ) {
				$arr['closed']         = current_time( 'timestamp' );
				$arr['active']         = 2;
				$arr['closed_comment'] = ( isset( $_POST['pbx_closed_comment'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['pbx_closed_comment'] ) ) ) : '' );
			}
			$wpdb->update( $wpdb->prefix . 'pb_requests', $arr, array( 'id' => $req_id ) );

			$updated_request_output = '';
			if ( ! isset( $arr['closed'] ) ) {
				$updated_request_output .= "<div id='praybox'>";
				$updated_request_output .= "<div class='title'>Your Prayer Request Has Been Updated<div style='clear:both;'></div></div>";
				$updated_request_output .= "<div class='intro'>Any changes that you have made to your prayer request have been updated.<div style='clear:both;'></div></div>";
				$updated_request_output .= "<div style='clear:both;'></div></div>";
			} else {
				$updated_request_output .= "<div id='praybox'>";
				$updated_request_output .= "<div class='title'>Your Prayer Request Has Been Closed<div style='clear:both;'></div></div>";
				$updated_request_output .= "<div class='intro'>You will no longer have access to edit this prayer request.<div style='clear:both;'></div></div>";
				$updated_request_output .= "<div style='clear:both;'></div></div>";
			}
			return $updated_request_output;
		}
		if ( ! isset( $_GET['pbid'] ) ) {
			if ( isset( $_POST['pbx_action'] ) && $_POST['pbx_action'] == 'submit_request' ) {
				// Submit Request to DB, Email Mgmt Link, and Display a Message

				$arr               = array();
				$arr['first_name'] = ( isset( $_POST['pbx_first_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_first_name'] ) ) ) : 'anon' );
				$arr['last_name']  = ( isset( $_POST['pbx_first_name'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_last_name'] ) ) ) : 'anon' );
				$arr['anon']       = ( isset( $_POST['pbx_anon'] ) && $_POST['pbx_anon'] == 'on' ? 1 : 0 );
				$arr['email']      = ( isset( $_POST['pbx_email'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_email'] ) ) ) : '' );
				if ( ! empty( $arr['email'] ) && ! is_email( $arr['email'] ) ) {
					$arr['email'] = '';
				}
				$arr['title']      = ( isset( $_POST['pbx_title'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_title'] ) ) ) : '' );
				$arr['body']       = ( isset( $_POST['pbx_body'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['pbx_body'] ) ) ) : '' );
				$arr['notify']     = ( isset( $_POST['pbx_notify'] ) && $_POST['pbx_notify'] == 'on' ? 1 : 0 );
				$arr['country']    = ( isset( $_POST['pbx_country'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_country'] ) ) ) : '' );
				$arr['state']      = ( isset( $_POST['pbx_state'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_state'] ) ) ) : '' );
				$arr['zip']        = ( isset( $_POST['pbx_zip'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_zip'] ) ) ) : '' );
				$arr['city']       = ( isset( $_POST['pbx_city'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_city'] ) ) ) : '' );
				$arr['address']    = ( isset( $_POST['pbx_address'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_address'] ) ) ) : '' );
				$arr['cat_id']     = ( isset( $_POST['pbx_cat_id'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pbx_cat_id'] ) ) ) : '' );
				$arr['googlevars'] = ( isset( $_POST['my_location_zoomlatLng'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['my_location_zoomlatLng'] ) ) ) : '' );
				$arr['authcode']   = rand_chars();
				$arr['ip_address'] = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
				$arr['active']     = ( pb_get_option( 'pb_admin_moderation' ) == 1 ) ? 0 : 1;

				$duplicate_count = duplicateCount( $arr['first_name'], $arr['last_name'], $arr['email'], $arr['title'], $arr['ip_address'] );

				$err  = '';
				$err .= ( pb_get_option( 'pb_turing_test_question' ) != '' && isset( $_POST['pbx_turing'] ) && $_POST['pbx_turing'] != pb_get_option( 'pb_turing_test_answer' ) ) ? '<li>Are you trying to spam this site?</li>' : '';
				$err .= ( isIPBanned( $arr['ip_address'] ) == 'fail' ) ? '<li>You are banned from using this resource.</li>' : '';
				$err .= ( $duplicate_count > 0 ) ? "<li>You have submitted an identical request and it is already listed.... $duplicate_count</li>" : '';
				$err .= ( $arr['first_name'] == '' ) ? '<li>You must provide your first name. Check the box if you would like to remain anonymous.</li>' : '';
				$err .= ( $arr['last_name'] == '' ) ? '<li>You must provide your last name. Check the box if you would like to remain anonymous.</li>' : '';
				$err .= ( $arr['email'] == '' ) ? '<li>Your email address cannot be blank</li>' : '';
				$err .= ( $arr['title'] == '' ) ? '<li>Your prayer request must have a title</li>' : '';
				$err .= ( $arr['body'] == '' ) ? '<li>Your prayer request may not be blank</li>' : '';

				// IF NO FLAGS, RUN IT
				if ( $err == '' ) {
					$arr['submitted'] = current_time( 'timestamp' );

					$wpdb->insert( $wpdb->prefix . 'pb_requests', $arr );
					$req_id         = $wpdb->insert_id;
					$management_url = getManagementUrl( $arr['authcode'] );
					$site_name      = get_bloginfo( 'name' );

					$email_to      = $arr['email'];
					$email_from    = pb_get_option( 'pb_reply_to_email' );
					$email_subject = 'Prayer Request Posted';
					$listings_page = get_permalink( pb_get_option( 'pb_listings_page' ) );
					$email_message = pb_get_option( 'pb_email_prefix' );

					if ( pb_get_option( 'pb_admin_moderation' ) == '1' ) {
						$email_message .= "\n\nYour prayer request has been submitted and is awaiting administrator moderation.\n\n";
					} else {
						$email_message .= "\n\nYour prayer request has been posted.\n\n";
					}
					if ( pb_get_option( 'pb_daily_email_disabled' ) != '1' ) {
						$email_message .= "If you have indicated that you would like to receive notifications, you will receive an email at the end of each day that your prayer request is lifted up to the Lord letting you know how many times you were prayed for that day.\n\n";
					}

					$email_message .= "If you would like to edit your prayer request or submit a praise report for an answered prayer, click here: $management_url\n\nIf you would like to view your prayer request along with other prayer requests that have been posted, click here: $listings_page\n\n";

					$email_message .= pb_get_option( 'pb_email_suffix' );
					$headers        = 'Reply-To:' . $site_name . ' <' . $email_from . '>' . "\r\n";
					$headers       .= 'From:' . $site_name . ' <' . $email_from . '>' . "\r\n";

					wp_mail( $email_to, $email_subject, $email_message, $headers );

					if ( pb_get_option( 'pb_admin_notify_email' ) != '' ) {
						// send admin email
						$admin_notify_email      = pb_get_option( 'pb_admin_notify_email' );
						$email_formatted_request = '"' . esc_attr( $arr['body'] ) . '"';

						$admin_subject = 'A New Prayer Request Has Been Submitted';
						$admin_message = 'A new prayer request titled "' . esc_attr( $arr['title'] ) . "\" has been submitted at $site_name. This is the request that was submitted:\n\n$email_formatted_request\n\nTo view this request, click here: $listings_page?req=$req_id";

						if ( strpos( $admin_notify_email, ',' ) !== false ) {
							$admin_notify_email_array = explode( ',', $admin_notify_email );

							foreach ( $admin_notify_email_array as $admin_notify_email ) {
								wp_mail( $admin_notify_email, $admin_subject, $admin_message, $headers );
							}
						} else {
							wp_mail( $admin_notify_email, $admin_subject, $admin_message, $headers );
						}
					}
					$submitted = 1;
				}
			} else {
				$err               = '';
				$arr               = array();
				$arr['first_name'] = '';
				$arr['last_name']  = '';
				$arr['anon']       = 0;
				$arr['email']      = '';
				$arr['title']      = '';
				$arr['body']       = '';
				$arr['notify']     = 0;
				$arr['address']    = '';
				$arr['city']       = '';
				$arr['state']      = '';
				$arr['country']    = '';
				$arr['zip']        = '';
				$arr['cat_id']     = 0;
				$arr['googlevars'] = '';
			}
			$output = "<div id='praybox'>";
			if ( isset( $submitted ) ) {
				$output .= "<div class='title'>Your Prayer Request Has Been Submitted<div style='clear:both;'></div></div>";
				if ( pb_get_option( 'pb_daily_email_disabled' ) == '1' ) {
					$output .= "<div class='intro'>You will be receiving an email shortly that contains a link that will allow you to update your prayer request. <div style='clear:both;'></div></div>";
				} else {
					$output .= "<div class='intro'>You will be receiving an email shortly that contains a link that will allow you to update your prayer request. If you have indicated that you would like to be notified when you are prayed for, you will receive an email once a day letting you know how many times your prayer request has been lifted up.<div style='clear:both;'></div></div>";
				}
			} else {
				// INITIAL SUBMISSION FORM OUTPUT
				$req_limit_maxlength = ( pb_get_option( 'pb_limit_chars' ) > 0 ) ? "maxlength='" . pb_get_option( 'pb_limit_chars' ) . "'" : '';
				$req_limit_span      = ( pb_get_option( 'pb_limit_chars' ) > 0 ) ? "<br /><span class='limit-note'>Limit " . pb_get_option( 'pb_limit_chars' ) . '</span>' : '';
				$anon_checked        = ( $arr['anon'] == 1 ) ? 'checked' : '';
				$notify_checked      = ( $arr['notify'] == 1 ) ? 'checked' : '';

				$output .= "<div class='title'>Submit Your Prayer Request<div style='clear:both;'></div></div>";
				$output .= "<div class='intro'>" . pb_get_option( 'pb_request_form_intro' ) . "<div style='clear:both;'></div></div>";
				if ( $err != '' ) {
					$output .= '<ul>' . wp_kses_post( $err ) . '</ul>';
				}
				// $output.="<p>your ip address is: ".$_SERVER['REMOTE_ADDR']."</p>";
				$output .= "<form method='post'><input type='hidden' name='pbx_action' value='submit_request' />";
				$output .= "<table class='subform'>";

				$output .= "<tr><td class='label req'>First Name:</td><td class='input'><input type='text' name='pbx_first_name' value='" . esc_attr( $arr['first_name'] ) . "' /></td></tr>";
				$output .= "<tr><td class='label req'>Last Name:</td><td class='input'><input type='text' name='pbx_last_name' value='" . esc_attr( $arr['last_name'] ) . "' /></td></tr>";
				$output .= "<tr><td>&nbsp;</td><td class='checkbox'><input type='checkbox' name='pbx_anon' $anon_checked /> I would like to remain anonymous. Please do not post my name.</td></tr>";
				$output .= "<tr><td class='label req'>Email Address:</td><td class='input'><input type='text' name='pbx_email' value='" . esc_attr( $arr['email'] ) . "' /></td></tr>";
				$output .= "<tr><td class='label req'>Prayer Request Title:</td><td class='input'><input type='text' name='pbx_title' value='" . esc_attr( $arr['title'] ) . "' /></td></tr>";
				$output .= "<tr><td class='label req'>Prayer Request:$req_limit_span</td><td class='input'><textarea name='pbx_body' $req_limit_maxlength >" . esc_attr( $arr['body'] ) . '</textarea></td></tr>';
				$output .= "<tr><td class='label req'>Category:</td><td class='select input'><select name='pbx_cat_id'>" . praybox_get_category_dropdown( $arr['cat_id'] ) . '</select></td></tr>';

				$output .= "<tr><td class='label req'>Country:</td><td class='select input'><select name='pbx_country' id='pbx_country'>" . praybox_get_country_dropdown( $arr['country'] ) . '</select></td></tr>';
				$output .= "<tr><td class='label'>Address</td><td class='input'><input type='text' name='pbx_address' id='pbx_address' value='" . esc_attr( $arr['address'] ) . "'/></td></tr>";
				$output .= "<tr><td class='label req'>City:</td><td class='input'><input type='text' name='pbx_city' id='pbx_city' value='" . esc_attr( $arr['city'] ) . "'/></td></tr>";
				$output .= "<tr><td class='label'>Zip:</td><td class='input'><input type='text' name='pbx_zip' id='pbx_zip' value='" . esc_attr( $arr['zip'] ) . "'/></td></tr>";
				$output .= "<tr><td class='label req'>State:</td><td class='input'><input type='text' name='pbx_state' id='pbx_state' value='" . esc_attr( $arr['state'] ) . "'/></td></tr>";

				$output .= "<tr><td class='label req'>Map it:</td><td class='input'><input type='button' name='wppb_point' id='wppb_point' value='" . __( 'Map it', 'rs-praybox' ) . "' class='button button-secondary' onclick='javascript:reset_initialize();'/>
					<p class='description'>" . __( '* Map It: Get location data from Google.', 'rs-praybox' ) . "</p>
					<input type='hidden' name='map-title' id='map-title' value='" . esc_attr( $arr['title'] ) . "'/>
					<input type='hidden' name='map-address' id='map-address' value='";

				if ( ! empty( $arr['address'] ) ) {
					$output .= esc_attr( trim( $arr['address'], ',' ) ) . ', ' .
						esc_attr( $arr['city'] ) . ', ' .
						esc_attr( $arr['state'] ) . ', ' .
						esc_attr( $arr['zip'] ) . ', ' .
						esc_attr( $arr['country'] );
				}
				$output .= "'/>";
				$output .= "<input type='hidden' name='my_location_zoomlatLng' id='my_location_zoomlatLng' value='" . esc_attr( $arr['googlevars'] ) . "'/>";
				$output .= "<p id='pb_add_locate'>" . __( 'You can give an exact location by dragging the pin on the map below, <strong>And click Submit button below</strong>.' ) . "</p>
					<div id='map'></div><br/>";

				$output .= '</td></tr>';

				if ( pb_get_option( 'pb_daily_email_disabled' ) != '1' ) {
					$output .= "<tr><td class='label'>&nbsp;</td><td class='checkbox'><input type='checkbox' name='pbx_notify' $notify_checked /> I would like to be notified (once per day) when I have been prayed for.</td></tr>";
				}

				if ( pb_get_option( 'pb_turing_test_question' ) != '' ) {
					$output .= "<tr><td class='label'>" . pb_get_option( 'pb_turing_test_question' ) . "</td><td class='input'><input type='text' autocapitalize='off' autocorrect='off' name='pbx_turing' /></td></tr>";
				}

				$output .= "<tr><td class='submit' colspan='2'><input type='submit' value='Submit My Prayer Request' /></td></tr>";
				$output .= '</table>';
				$output .= '</form>';
			}

			$output .= "<div style='clear:both;'></div></div>";

			add_action(
				'wp_footer',
				function() {
					require_once __DIR__ . '/templates/front/front_request_form_map.php';
				}
			);
			return $output;
		} else {
			$authcode         = ( isset( $_GET['pbid'] ) ) ? trim( sanitize_text_field( wp_unslash( $_GET['pbid'] ) ) ) : false;
			$mgmt_form_output = '';
			if ( requestStatus( $authcode ) == 'active' ) {
				// IF REQUEST IS OPEN
				$req_limit_maxlength = ( pb_get_option( 'pb_limit_chars' ) > 0 ) ? "maxlength='" . pb_get_option( 'pb_limit_chars' ) . "'" : '';
				$req_limit_span      = ( pb_get_option( 'pb_limit_chars' ) > 0 ) ? "<br /><span class='limit-note'>Limit " . pb_get_option( 'pb_limit_chars' ) . '</span>' : '';
				$arr                 = $wpdb->get_row( 'SELECT * FROM ' . $wpdb->prefix . "pb_requests WHERE authcode='" . esc_attr( $authcode ) . "'", ARRAY_A );
				$req_id              = $arr['id'];
				$body                = prePgphOutput( $arr['body'] );

				$mgmt_form_output .= "<div id='praybox'>";
				$mgmt_form_output .= "<div class='title'>Make Changes to Your Prayer Request<div style='clear:both;'></div></div>";
				$mgmt_form_output .= "<div class='intro'>Use the form below to make changes to your prayer request listing.<div style='clear:both;'></div></div>";
				$mgmt_form_output .= "<form method='post'><input type='hidden' name='pbx_action' value='update_request' /><input type='hidden' name='req_id' value='" . esc_attr( $req_id ) . "' />";
				$mgmt_form_output .= "<table class='subform'>";

				$mgmt_form_output .= "<tr><td class='label req'>First Name:</td><td class='input'><input type='text' name='pbx_first_name' value='" . esc_attr( $arr['first_name'] ) . "' /></td></tr>";
				$mgmt_form_output .= "<tr><td class='label req'>Last Name:</td><td class='input'><input type='text' name='pbx_last_name' value='" . esc_attr( $arr['last_name'] ) . "' /></td></tr>";
				$mgmt_form_output .= "<tr><td>&nbsp;</td><td class='checkbox'><input type='checkbox' name='pbx_anon' " . checked( $arr['anon'], 1, false ) . ' /> I would like to remain anonymous. Please do not post my name.</td></tr>';
				$mgmt_form_output .= "<tr><td class='label req'>Email Address:</td><td class='input'><input type='text' name='pbx_email' value='" . esc_attr( $arr['email'] ) . "' /></td></tr>";
				$mgmt_form_output .= "<tr><td class='label req'>Prayer Request Title:</td><td class='input'><input type='text' name='pbx_title' value='" . esc_attr( $arr['title'] ) . "' /></td></tr>";
				$mgmt_form_output .= "<tr><td class='label req'>Prayer Request:$req_limit_span</td><td class='input'><textarea name='pbx_body' $req_limit_maxlength >" . esc_attr( $arr['body'] ) . '</textarea></td></tr>';
				$mgmt_form_output .= "<tr><td class='label req'>Category:</td><td class='select input'><select name='pbx_cat_id'>" . praybox_get_category_dropdown( $arr['cat_id'] ) . '</select></td></tr>';

				$mgmt_form_output .= "<tr><td class='label req'>Country:</td><td class='select input'><select name='pbx_country' id='pbx_country'>" . praybox_get_country_dropdown( $arr['country'] ) . '</select></td></tr>';
				$mgmt_form_output .= "<tr><td class='label'>Address</td><td class='input'><input type='text' name='pbx_address' id='pbx_address' value='" . esc_attr( $arr['address'] ) . "'/></td></tr>";
				$mgmt_form_output .= "<tr><td class='label req'>City:</td><td class='input'><input type='text' name='pbx_city' id='pbx_city' value='" . esc_attr( $arr['city'] ) . "'/></td></tr>";
				$mgmt_form_output .= "<tr><td class='label'>Zip:</td><td class='input'><input type='text' name='pbx_zip' id='pbx_zip' value='" . esc_attr( $arr['zip'] ) . "'/></td></tr>";
				$mgmt_form_output .= "<tr><td class='label req'>State:</td><td class='input'><input type='text' name='pbx_state' id='pbx_state' value='" . esc_attr( $arr['state'] ) . "'/></td></tr>";
				$mgmt_form_output .= "<tr><td class='label req'>Map it:</td><td class='input'><input type='button' name='wppb_point' id='wppb_point' value='" . __( 'Map it', 'rs-praybox' ) . "' class='button button-secondary' onclick='javascript:reset_initialize();'/>
					<p class='description'>" . __( '* Map It: Get location data from Google.', 'rs-praybox' ) . "</p>
					<input type='hidden' name='map-title' id='map-title' value='" . esc_attr( $arr['title'] ) . "'/>
					<input type='hidden' name='map-address' id='map-address' value='";

				if ( ! empty( $arr['address'] ) ) {
					$mgmt_form_output .= esc_attr( trim( $arr['address'], ',' ) ) . ', ' .
						esc_attr( $arr['city'] ) . ', ' .
						esc_attr( $arr['state'] ) . ', ' .
						esc_attr( $arr['zip'] ) . ', ' .
						esc_attr( $arr['country'] );
				}
				$mgmt_form_output .= "'/>";
				$mgmt_form_output .= "<input type='hidden' name='my_location_zoomlatLng' id='my_location_zoomlatLng' value='" . esc_attr( $arr['googlevars'] ) . "'/>
					<p id='pb_add_locate'>" . __( 'You can give an exact location by dragging the pin on the map below, <strong>And click Submit button below</strong>.' ) . "</p>
					<div id='map'></div><br/>";

				$mgmt_form_output .= '</td></tr>';

				add_action(
					'wp_footer',
					function() {
						require_once __DIR__ . '/templates/front/front_request_form_map.php';
					}
				);

				if ( pb_get_option( 'pb_daily_email_disabled' ) != '1' ) {
					$mgmt_form_output .= "<tr><td class='label'>&nbsp;</td><td class='checkbox'><input type='checkbox' name='pbx_notify' " . checked( $arr['notify'], 1, false ) . ' /> I would like to be notified (once per day) when I have been prayed for.</td></tr>';
				}
				$mgmt_form_output .= "<tr><td colspan='2'><hr /></td></tr>";
				$mgmt_form_output .= "<tr><td class='label'>&nbsp;</td><td class='checkbox'><input type='checkbox' name='pbx_closed' value='on'/> I would like to close this prayer request.</td></tr>";
				$mgmt_form_output .= "<tr><td class='label'>Praise Report:</td><td class='input'><textarea name='pbx_closed_comment'></textarea></td></tr>";
				$mgmt_form_output .= "<tr><td class='submit' colspan='2'><input type='submit' value='Update My Prayer Request' /></td></tr>";
				$mgmt_form_output .= '</table>';
				$mgmt_form_output .= '</form>';
				$mgmt_form_output .= "<div style='clear:both;'></div></div>";
			} elseif ( requestStatus( $authcode ) == 'pending' ) {
				// IF REQUEST IS CLOSED
				$mgmt_form_output .= "<div id='praybox'>";
				$mgmt_form_output .= "<div class='title'>This Request Is Pending Review<div style='clear:both;'></div></div>";
				$mgmt_form_output .= "<div class='intro'>This prayer request cannot be edited while it is being reviewed.<div style='clear:both;'></div></div>";
				$mgmt_form_output .= "<div style='clear:both;'></div></div>";
			} elseif ( requestStatus( $authcode ) == 'closed' ) {
				// IF REQUEST IS CLOSED
				$mgmt_form_output .= "<div id='praybox'>";
				$mgmt_form_output .= "<div class='title'>This Request Has Been Closed<div style='clear:both;'></div></div>";
				$mgmt_form_output .= "<div class='intro'>Sorry, this Prayer Request has been closed and can no longer be edited.<div style='clear:both;'></div></div>";
				$mgmt_form_output .= "<div style='clear:both;'></div></div>";
			} else {
				$mgmt_form_output .= "<div id='praybox'>";
				$mgmt_form_output .= "<div class='title'>Request Not Found<div style='clear:both;'></div></div>";
				$mgmt_form_output .= "<div style='clear:both;'></div></div>";
			}
			return $mgmt_form_output;
		}
	}

	/**
	 *
	 *
	 */
	public function display_pb_praisereports( $atts ) {
		global $wpdb;
		global $post;
		$page_id               = $post->ID;
		$permalink             = get_permalink( $page_id );
		$praise_report_output  = "<div id='praybox'>";
		$praise_report_output .= displayPraiseReports();
		$praise_report_output .= "<div style='clear:both;'></div></div>";
		return $praise_report_output;
	}

	/**
	 *
	 *
	 */
	public function display_pb_requests( $atts ) {
		global $wpdb;
		global $post;

		$page_id   = $post->ID;
		$permalink = get_permalink( pb_get_option( 'pb_listings_page' ) );

		if ( ( isset( $_GET['req'] ) ) && ( is_numeric( $_GET['req'] ) ) ) {
			// VIEW DETAILS OUTPUT
			$req_id         = trim( sanitize_text_field( wp_unslash( $_GET['req'] ) ) );
			$prayer_request = $wpdb->get_row( 'SELECT first_name,last_name,anon,title,body FROM ' . $wpdb->prefix . 'pb_requests WHERE id=' . (int) $req_id );
			$first_name     = esc_attr( $prayer_request->first_name );
			$last_name      = esc_attr( $prayer_request->last_name );
			$anon           = $prayer_request->anon;
			if ( $prayer_request->title != '' ) {
				$title = esc_attr( $prayer_request->title );
			} else {
				$title = '<em>Untitled</em>';
			}
			$body = prePgphOutput( $prayer_request->body );
			if ( $anon != 1 ) {
				$display_name = $first_name . ' ' . $last_name;
			} else {
				$display_name = '<em>Anonymous</em>';
			}
			$view_details_output  = "<div id='praybox'>";
			$view_details_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
			$view_details_output .= "<div class='title'>" . esc_attr( $title ) . "<div style='clear:both;'></div></div>";
			$view_details_output .= "<table class='details'>";
			$view_details_output .= "<tr><td class='label'>Submitted By:</td><td class='content'>" . wp_kses_post( $display_name ) . '';
			$view_details_output .= "<form class='flag' method='post' action='" . esc_url( $permalink ) . "'><i class='spinner'></i><input type='hidden' name='action' value='flag_this_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' name='submit' class='flag_this_request' data-id='" . esc_attr( $req_id ) . "' value='Report Abuse' /></form>";
			$view_details_output .= '</td></tr>';
			$view_details_output .= "<tr><td class='label'>Prayer Request:</td><td class='content'>" . wp_kses_post( $body ) . '</td></tr>';
			$view_details_output .= "<tr><td class='response' colspan='2'>";
			$view_details_output .= "<form method='post' action='" . esc_url( $permalink ) . "'><i class='spinner'></i><input type='hidden' name='action' value='prayed_for' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' name='submit' class='prayed_for' data-id='" . esc_attr( $req_id ) . "' value='I Prayed For You' /></form>";
			$view_details_output .= '</td></tr>';
			$view_details_output .= '</table>';
			$view_details_output .= "<div style='clear:both;'></div></div>";
			return $view_details_output;
		} elseif ( isset( $_POST['action'] ) && $_POST['action'] == 'flag_this_request' ) {
			// PRAYED FOR INSERT SCRIPT AND CONTENT
			$req_id     = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$time_now   = current_time( 'timestamp' );
			$ip_address = $_SERVER['REMOTE_ADDR'];
			$wpdb->insert(
				$wpdb->prefix . 'pb_flags',
				array(
					'request_id'   => $req_id,
					'flagged_date' => $time_now,
					'ip_address'   => $ip_address,
				)
			);

			if ( isIPBanned( $ip_address ) == 'pass' ) {
				$flag_action_output  = "<div id='praybox'>";
				$flag_action_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
				$flag_action_output .= "<div class='thankyou'>Thank you for reporting inappropriate content.<div style='clear:both;'></div></div>";
				$flag_action_output .= "<div style='clear:both;'></div></div>";
			} else {
				$flag_action_output  = "<div id='praybox'>";
				$flag_action_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
				$flag_action_output .= "<div class='thankyou'>Sorry, you're not allowed to do that.<div style='clear:both;'></div></div>";
				$flag_action_output .= "<div style='clear:both;'></div></div>";
			}
			return $flag_action_output;
		} elseif ( isset( $_POST['action'] ) && $_POST['action'] == 'prayed_for' ) {
			// PRAYED FOR INSERT SCRIPT AND CONTENT
			$req_id     = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$time_now   = current_time( 'timestamp' );
			$ip_address = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
			$wpdb->insert(
				$wpdb->prefix . 'pb_prayedfor',
				array(
					'request_id'     => $req_id,
					'prayedfor_date' => $time_now,
					'ip_address'     => $ip_address,
				)
			);
			$view_details_output  = "<div id='praybox'>";
			$view_details_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
			$view_details_output .= "<div class='thankyou'>Thank you for lifting up this request in prayer.<div style='clear:both;'></div></div>";
			$view_details_output .= "<div style='clear:both;'></div></div>";
			return $view_details_output;
		} else {
			// REQUEST LIST OUTPUT CONTENT
			if ( isset( $_GET['pg'] ) ) {
				$page = trim( sanitize_text_field( wp_unslash( $_GET['pg'] ) ) );
			} else {
				$page = 1;
			}
			return displayRequests( $page, $permalink );
		}
	}

	/**
	 * Shortcode.
	 * also called from pb_ajax_pray_details();
	 */
	public function display_pb_requests_map( $atts = array() ) {
		global $wpdb, $post;

		$page_id   = $post->ID;
		$permalink = get_permalink( pb_get_option( 'pb_listings_page' ) );

		if ( ( isset( $_GET['req'] ) ) && ( is_numeric( $_GET['req'] ) ) ) {
			// VIEW DETAILS OUTPUT
			$req_id         = trim( sanitize_text_field( wp_unslash( $_GET['req'] ) ) );
			$prayer_request = $wpdb->get_row( 'SELECT first_name,last_name,anon,title,body FROM ' . $wpdb->prefix . 'pb_requests WHERE id=' . (int) $req_id );
			$first_name     = esc_attr( $prayer_request->first_name );
			$last_name      = esc_attr( $prayer_request->last_name );
			$anon           = $prayer_request->anon;
			if ( $prayer_request->title != '' ) {
				$title = esc_attr( $prayer_request->title );
			} else {
				$title = '<em>Untitled</em>';
			}
			$body = prePgphOutput( $prayer_request->body );
			if ( $anon != 1 ) {
				$display_name = $first_name . ' ' . $last_name;
			} else {
				$display_name = '<em>Anonymous</em>';
			}

			if ( ! defined( 'DOING_AJAX' ) ) { // When called from pb_ajax_pray_details(), we dont want this.
				$view_details_output  = "<div id='praybox'>";
				$view_details_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
				$view_details_output .= "<div class='title'>" . esc_attr( $title ) . "<div style='clear:both;'></div></div>";
			}
			$view_details_output .= "<table class='details'>";
			$view_details_output .= "<tr><td class='label'>Submitted By:</td><td class='content'>" . wp_kses_post( $display_name ) . '';
			$view_details_output .= "<form class='flag' method='post' action='" . esc_url( $permalink ) . "'><i class='spinner'></i><input type='hidden' name='action' value='flag_this_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' name='submit' class='flag_this_request' data-id='" . esc_attr( $req_id ) . "' value='Report Abuse' /></form>";
			$view_details_output .= '</td></tr>';
			$view_details_output .= "<tr><td class='label'>Prayer Request:</td><td class='content'>" . wp_kses_post( $body ) . '</td></tr>';
			$view_details_output .= "<tr><td class='response' colspan='2'>";
			$view_details_output .= "<form method='post' action='" . esc_url( $permalink ) . "'><i class='spinner'></i><input type='hidden' name='action' value='prayed_for' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' name='submit' class='prayed_for' data-id='" . esc_attr( $req_id ) . "' value='I Prayed For You' /></form>";
			$view_details_output .= '</td></tr>';
			$view_details_output .= '</table>';

			if ( ! defined( 'DOING_AJAX' ) ) {
				$view_details_output .= "<div style='clear:both;'></div></div>";
			}
			return $view_details_output;
		} elseif ( isset( $_POST['action'] ) && $_POST['action'] == 'flag_this_request' ) {
			// PRAYED FOR INSERT SCRIPT AND CONTENT
			$req_id     = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$time_now   = current_time( 'timestamp' );
			$ip_address = $_SERVER['REMOTE_ADDR'];
			$wpdb->insert(
				$wpdb->prefix . 'pb_flags',
				array(
					'request_id'   => $req_id,
					'flagged_date' => $time_now,
					'ip_address'   => $ip_address,
				)
			);

			if ( isIPBanned( $ip_address ) == 'pass' ) {
				$flag_action_output  = "<div id='praybox'>";
				$flag_action_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
				$flag_action_output .= "<div class='thankyou'>Thank you for reporting inappropriate content.<div style='clear:both;'></div></div>";
				$flag_action_output .= "<div style='clear:both;'></div></div>";
			} else {
				$flag_action_output  = "<div id='praybox'>";
				$flag_action_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
				$flag_action_output .= "<div class='thankyou'>Sorry, you're not allowed to do that.<div style='clear:both;'></div></div>";
				$flag_action_output .= "<div style='clear:both;'></div></div>";
			}
			return $flag_action_output;
		} elseif ( isset( $_POST['action'] ) && $_POST['action'] == 'prayed_for' ) {
			// PRAYED FOR INSERT SCRIPT AND CONTENT
			$req_id     = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
			$time_now   = current_time( 'timestamp' );
			$ip_address = trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
			$wpdb->insert(
				$wpdb->prefix . 'pb_prayedfor',
				array(
					'request_id'     => $req_id,
					'prayedfor_date' => $time_now,
					'ip_address'     => $ip_address,
				)
			);
			$view_details_output  = "<div id='praybox'>";
			$view_details_output .= "<div class='back'><a href='" . esc_url( $permalink ) . "'><< Back to Request List</a><div style='clear:both;'></div></div>";
			$view_details_output .= "<div class='thankyou'>Thank you for lifting up this request in prayer.<div style='clear:both;'></div></div>";
			$view_details_output .= "<div style='clear:both;'></div></div>";
			return $view_details_output;
		} else {
			// REQUEST LIST OUTPUT CONTENT
			if ( isset( $_GET['pg'] ) ) {
				$page = trim( sanitize_text_field( wp_unslash( $_GET['pg'] ) ) );
			} else {
				$page = 1;
			}
			return displayRequestsMap( $page, $permalink );
		}
	}

}
