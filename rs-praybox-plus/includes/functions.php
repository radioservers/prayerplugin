<?php
defined( 'ABSPATH' ) or die( 'Silence' );

/* PLUGIN FUNCTIONS */

// THIS FUNCTION NO LONGER NEEDS TO BE CALLED. LEAVING IT FOR NOW.
function clean( $string ) {
	die( 'Failed to clean string' );
	// return trim( sanitize_text_field( wp_unslash( $string ) ) );
}

function howManyFlags( $req_id ) {
	global $wpdb;
	return $wpdb->get_var( 'SELECT count(*) as cnt FROM ' . $wpdb->prefix . "pb_flags WHERE request_id='" . (int) $req_id . " '" );
}
function howManyPrayers( $req_id ) {
	global $wpdb;
	return $wpdb->get_var( 'SELECT count(id) as cnt FROM ' . $wpdb->prefix . 'pb_prayedfor WHERE request_id=' . (int) $req_id );
}
function isIPBanned( $ip ) {
	global $wpdb;
	$result = $wpdb->get_var( 'SELECT count(id) as cnt FROM ' . $wpdb->prefix . "pb_banned_ips WHERE ip_address='" . esc_attr( $ip ) . "'" );
	if ( empty( $result ) ) {
		return 'pass';
	} else {
		return 'fail';
	}
}
function prePgphOutput( $input ) {
	$reporder = array( "\\r\\n", "\\n", "\\r" );
	$badwords = array( 'fuck', 'shit', 'cunt', 'penis', 'bastard' );

	$step1  = str_replace( $reporder, '||', $input );
	$step2  = str_replace( $badwords, '[omitted]', $step1 );
	$step3  = stripslashes( $step2 );
	$output = str_replace( '||', '<br />', $step3 );

	return $output;
}
function requestStatus( $authcode ) {
	// returns active, pending, or closed
	global $wpdb;
	$active_status = $wpdb->get_row( 'SELECT active FROM ' . $wpdb->prefix . "pb_requests WHERE authcode='" . esc_attr( $authcode ) . "'" );

	if ( $active_status ) {
		switch ( $active_status->active ) {
			case 0:
				$return = 'pending';
				break;
			case 1:
				$return = 'active';
				break;
			case 2:
				$return = 'closed';
				break;
			case 3:
				$return = 'archived';
				break;
		}
		return $return;
	}
}
function rand_chars() {
	return wp_generate_password( 12, false, false );
}

function duplicateCount( $fname, $lname, $email, $title, $ipaddy ) {
	global $wpdb;
	return $wpdb->get_var(
		'SELECT COUNT(*) as cnt FROM ' . $wpdb->prefix . "pb_requests WHERE 
			first_name='" . esc_attr( $fname ) . "' AND 
			last_name='" . esc_attr( $lname ) . "' AND 
			email='" . esc_attr( $email ) . "' AND 
			title='" . esc_attr( $title ) . "' AND 
			ip_address='" . esc_attr( $ipaddy ) . "'"
	);
}

function getRequestList( $status, $include_checkboxes = 0 ) {
	// THIS FUNCTION IS FOR PENDING, ACTIVE, CLOSED, OR ARCHIVED PRAYER REQUESTS
	switch ( $status ) {
		case 'pending':
			$querycond = 'WHERE active=0 AND closed=0';
			break;
		case 'active':
			$querycond = 'WHERE active=1';
			break;
		case 'closed':
			$querycond = 'WHERE active=2';
			break;
		case 'archived':
			$querycond = 'WHERE active=3';
			break;
	}

	global $wpdb;
	$requests = $wpdb->get_results( 'SELECT id,first_name,last_name,email,title,body,ip_address,submitted FROM ' . $wpdb->prefix . "pb_requests $querycond ORDER BY submitted DESC" );

	$output = '';
	foreach ( $requests as $req ) {
		$req_id      = $req->id;
		$first_name  = stripslashes( $req->first_name );
		$last_name   = stripslashes( $req->last_name );
		$email       = $req->email;
		$title       = stripslashes( $req->title );
		$body        = prePgphOutput( $req->body );
		$ip          = $req->ip_address;
		$submitted   = date( 'm-d-y', $req->submitted );
		$num_prayers = howManyPrayers( $req_id );

		$output .= "<tr class='datarow'>";
		$output .= ( $include_checkboxes == 1 ) ? "<td><input type='checkbox' class='praybox-id-checkbox' name='req_id' value='" . esc_attr( $req_id ) . "' /></td>" : '';
		$output .= '<td>' . esc_attr( $req_id ) . '</td><td>' . esc_attr( $first_name . ' ' . $last_name ) . '<br />' . esc_attr( $email ) . '</td><td><strong>' . esc_attr( $title ) . '</strong><br />' . esc_attr( $body ) . '</td><td>' . esc_attr( $ip ) . '</td><td>' . esc_attr( $submitted ) . "</td><td><span class='prayed-num prayed-num-" . esc_attr( $req_id ) . "'>" . esc_attr( $num_prayers ) . "</span></td><td align='center'>";

		if ( $status == 'pending' ) {
			$output .= "<form method='post'><input type='hidden' name='action' value='approve_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Approve' /></form>";
			$output .= "<form method='post'><input type='hidden' name='action' value='edit_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Edit' /></form>";
			$output .= "<form method='post'><input type='hidden' name='action' value='remove_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Remove' /></form>";
			$output .= "<form method='post'><input type='hidden' name='action' value='remove_ban' /><input type='hidden' name='pb_ip_address' value='" . esc_attr( $ip ) . "' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Remove/Ban' /></form>";
		}
		if ( $status == 'active' ) {
			$output .= "<form method='post'><input type='hidden' name='action' value='edit_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Edit' /></form>";
			$output .= "<form method='post'><input type='hidden' name='action' value='remove_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Remove' /></form>";
			$output .= "<form method='post'><input type='hidden' name='action' value='close_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Close' /></form>";
			$output .= "<form method='post'><input type='hidden' name='action' value='remove_ban' /><input type='hidden' name='pb_ip_address' value='" . esc_attr( $ip ) . "' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Remove/Ban' /></form>";
		}
		if ( $status == 'closed' ) {
			$output .= "<form method='post'><input type='hidden' name='action' value='archive_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Archive' /></form>";
			$output .= "<form method='post'><input type='hidden' name='action' value='remove_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Remove' /></form>";
			$output .= "<form method='post'><input type='hidden' name='action' value='reopen_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Reopen' /></form>";
		}

		$output .= '</td></tr>';
	}
	return $output;
}

function getPraiseReports() {
	global $wpdb;
	$requests = $wpdb->get_results( 'SELECT id,first_name,last_name,email,closed_comment,title,body,ip_address,submitted FROM ' . $wpdb->prefix . "pb_requests WHERE closed_comment!='' ORDER BY submitted DESC" );

	$output = '';
	foreach ( $requests as $req ) {
		$req_id         = $req->id;
		$first_name     = stripslashes( $req->first_name );
		$last_name      = stripslashes( $req->last_name );
		$email          = $req->email;
		$closed_comment = prePgphOutput( $req->closed_comment );
		$title          = stripslashes( $req->title );
		$body           = prePgphOutput( $req->body );
		$ip             = $req->ip_address;
		$submitted      = date( 'm-d-y', $req->submitted );
		$num_prayers    = howManyPrayers( $req_id );

		$output .= "<tr class='datarow'><td>" . esc_attr( $req_id ) . '</td>
					<td>' . esc_attr( $first_name . ' ' . $last_name ) . '<br />' . esc_attr( $email ) . '</td>
					<td><strong>' . esc_attr( $title ) . '</strong><br />' . wp_kses_post( $body ) . '<br />
					<strong>Praise Report:</strong><br />' . wp_kses_post( $closed_comment ) . "</td>
					<td><span class='prayed-num prayed-num-" . esc_attr( $req_id ) . "'>" . esc_attr( $num_prayers ) . "</span></td><td align='center'>";

		$display_array = $wpdb->get_row( 'SELECT req_id FROM ' . $wpdb->prefix . 'pb_praise_reports WHERE req_id=' . (int) $req_id );

		$output .= "<form method='post'><input type='hidden' name='action' value='edit_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Edit' /></form>";
		if ( $display_array == null ) {
			$output .= "<form method='post'><input type='hidden' name='action' value='show_praise_report' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Show' /></form>";
		} else {
			$output .= "<form method='post'><input type='hidden' name='action' value='dont_show_praise_report' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' class='button-secondary' value='Hide' /></form>";
		}

		$output .= '</td></tr>';
	}
	return $output;
}

function displayRequests( $page, $permalink ) {
	global $wpdb;

	$flag_thresh = ( ! is_null( pb_get_option( 'pb_flag_threshhold' ) ) ) ? pb_get_option( 'pb_flag_threshhold' ) : 0;
	if ( pb_get_option( 'pb_timeframe_display' ) == '0' ) {
		$time_condition = '';
	} else {
		$timeframe      = strtotime( '-' . pb_get_option( 'pb_timeframe_display' ) . ' days' );
		$time_condition = "AND submitted>$timeframe";
	}
	$listingsperpage = pb_get_option( 'pb_page_display' );

	$page_condition = ( $listingsperpage != 0 ) ? 'LIMIT ' . ( $page - 1 ) * $listingsperpage . ',' . $listingsperpage : '';

	$this_display_qry_from  = 'FROM ' . $wpdb->prefix . "pb_requests WHERE active='1' $time_condition ORDER BY submitted DESC $page_condition";
	$total_display_qry_from = 'FROM ' . $wpdb->prefix . "pb_requests WHERE active='1' $time_condition";

	$active_requests    = $wpdb->get_results( "SELECT id,title,body,submitted $this_display_qry_from" );
	$num_requests       = $wpdb->get_var( "SELECT count(id) as cnt $this_display_qry_from" );
	$total_num_requests = $wpdb->get_var( "SELECT count(id) as cnt $total_display_qry_from" );

	$req_list_output  = "<div id='praybox'>";
	$req_list_output .= "<div class='intro'>" . wp_kses_post( pb_get_option( 'pb_request_list_intro' ) ) . "<div style='clear:both;'></div></div>";

	if ( $num_requests == 0 ) {
		$req_list_output .= "<p class='pbx-text'>No requests have been submitted yet.</p>";
		$req_list_output .= '</div>';
	} else {
		if ( $listingsperpage != 0 ) {
			$total_pages = ceil( $total_num_requests / $listingsperpage );
			if ( $total_pages != 1 ) {
				$i                = 1;
				$req_list_output .= "<div class='pagination'>Page: ";
				while ( $i <= $total_pages ) {
					if ( $page == $i ) {
						$linkclass = " class='active'";
					} else {
						$linkclass = '';
					}
					$req_list_output .= " <a href='" . add_query_arg( 'pg', $i, $permalink ) . ' ' . $linkclass . '>' . $i . '</a>';
					$i++;
				}
				$req_list_output .= '</div>';
			}
		}

		$req_list_output .= "<table class='praybox praybox" . __LINE__ . "'>";
		$req_list_output .= "<tr class='pb-titlerow'><td>Request Title</td><td># Prayers</td><td>Date</td><td>&nbsp;</td></tr>";

		foreach ( $active_requests as $a_req ) {
			$req_id = $a_req->id;
			$title  = stripslashes( $a_req->title );
			if ( $a_req->title != '' ) {
				$title = stripslashes( $a_req->title );
			} else {
				$title = '<em>Untitled</em>';
			}
			$body        = stripslashes( $a_req->body );
			$submitted   = date( 'm-d-Y', $a_req->submitted );
			$num_prayers = howManyPrayers( $req_id );
			$num_flags   = howManyFlags( $req_id );

			$flag_ratio = ( $flag_thresh != 0 ) ? $num_flags / $flag_thresh : 0;

			if ( $flag_ratio < 1 ) {
				$req_list_output .= "<tr class='pb-datarow'><td>" . esc_attr( $title ) . "</td><td><span class='prayed-num prayed-num-" . esc_attr( $req_id ) . "'>" . esc_attr( $num_prayers ) . '</span></td><td>' . esc_attr( $submitted ) . "</td><td class='input'>";
				$req_list_output .= "<a href='" . esc_url( add_query_arg( 'req', $req_id, $permalink ) ) . "'>View Details</a>";
				$req_list_output .= '</td></tr>';
			}
		}
		$req_list_output .= '</table>';

		if ( $listingsperpage != 0 ) {
			$total_pages = ceil( $total_num_requests / $listingsperpage );
			if ( $total_pages != 1 ) {
				$i                = 1;
				$req_list_output .= "<div class='pagination'>Page: ";
				while ( $i <= $total_pages ) {
					if ( $page == $i ) {
						$linkclass = " class='active'";
					} else {
						$linkclass = '';
					}
					$req_list_output .= " <a href='" . esc_url( add_query_arg( 'pg', $i, $permalink ) ) . "' " . $linkclass . '>' . $i . '</a>';
					$i++;
				}
				$req_list_output .= '</div>';
			}
		}

		$req_list_output .= "<div style='clear:both;'></div></div>";
	}
	return $req_list_output;
}

/**
 * Display Request with Map!
 *
 * @since 1.0.0;
 *
 * From Shortcode: pb-requests-map;
 */
function displayRequestsMap( $page, $permalink ) {
	global $wpdb;

	$flag_thresh = ( ! is_null( pb_get_option( 'pb_flag_threshhold' ) ) ) ? pb_get_option( 'pb_flag_threshhold' ) : 0;
	if ( pb_get_option( 'pb_timeframe_display' ) == '0' ) {
		$time_condition = '';
	} else {
		$timeframe      = strtotime( '-' . (int) pb_get_option( 'pb_timeframe_display' ) . ' days' );
		$time_condition = "AND submitted > $timeframe";
	}
	$listingsperpage = pb_get_option( 'pb_page_display' );

	$page_condition = ( $listingsperpage != 0 ) ? 'LIMIT ' . ( $page - 1 ) * $listingsperpage . ',' . $listingsperpage : '';

	$this_display_qry_from  = 'FROM ' . $wpdb->prefix . "pb_requests WHERE active='1' $time_condition ORDER BY submitted DESC $page_condition";
	$total_display_qry_from = 'FROM ' . $wpdb->prefix . "pb_requests WHERE active='1' $time_condition";

	$active_requests    = $wpdb->get_results( "SELECT * $this_display_qry_from" );
	$num_requests       = $wpdb->get_var( "SELECT count(id) as cnt $this_display_qry_from" );
	$total_num_requests = $wpdb->get_var( "SELECT count(id) as cnt $total_display_qry_from" );

	$req_list_output  = "<div id='praybox'>";
	$req_list_output .= "<div id='wppb_container' class='intro'>" . wp_kses_post( pb_get_option( 'pb_request_list_intro' ) ) . "<div style='clear:both;'></div></div>";
	$req_list_output .= "<div id='map'></div>";

	$req_list_table = '';
	if ( $num_requests == 0 ) {
		$req_list_output .= "<p class='pbx-text'>No requests have been submitted yet.</p>";
		$req_list_output .= '</div>';
	} else {
		if ( $listingsperpage != 0 ) {
			$total_pages = ceil( $total_num_requests / $listingsperpage );
			if ( $total_pages != 1 ) {
				$i               = 1;
				$req_list_table .= "<div class='pagination'>Page: ";
				while ( $i <= $total_pages ) {
					if ( $page == $i ) {
						$linkclass = " class='active'";
					} else {
						$linkclass = '';
					}
					$req_list_table .= " <a href='" . esc_url( add_query_arg( 'pg', $i, $permalink ) ) . ' ' . $linkclass . '>' . $i . '</a>';
					$i++;
				}
				$req_list_table .= '</div>';
			}
		}

		$req_list_table .= "<table class='praybox praybox" . __LINE__ . "'>";
		$req_list_table .= "<tr class='pb-titlerow'><td>&nbsp;</td><td>Request Title</td><td>Location</td><td>Date</td><td># Prayers</td><td>&nbsp;</td></tr>";

		$map_location = array();
		$kk           = 0;
		$cat_strip    = array();
		foreach ( $active_requests as $a_req ) {
			$req_id = $a_req->id;

			if ( empty( $a_req->googlevars ) ) {
				continue;
			}

			$latLng = $a_req->googlevars;
			$latLng = explode( ';;', $latLng );
			$latLng = str_replace( array( '(', ')' ), '', $latLng[1] );
			$latLng = explode( ',', $latLng );
			if ( empty( $latLng[1] ) ) {
				continue;
			}

			if ( $flag_thresh != 0 ) {
				$num_flags  = howManyFlags( $req_id );
				$flag_ratio = $num_flags / $flag_thresh;
				if ( $flag_ratio > 1 ) {
					continue;
				}
			}

			$title = trim( esc_attr( $a_req->title ) );
			if ( $title == '' ) {
				$title = '<em>Untitled</em>';
			}
			$body        = esc_attr( $a_req->body );
			$location    =
			$submitted   = date( 'm-d-Y', $a_req->submitted );
			$num_prayers = howManyPrayers( $req_id );
			$location    = array();
			$location[]  = ( ! empty( $a_req->city ) ? esc_attr( $a_req->city ) . ', ' : '' );
			$location[]  = ( ! empty( $a_req->zip ) ? esc_attr( $a_req->zip ) . ',<br/>' : '' );
			$location[]  = ( ! empty( $a_req->state ) ? esc_attr( $a_req->state ) . ', ' : '' );
			$location[]  = ( ! empty( $a_req->country ) ? esc_attr( $a_req->country ) : '' );
			$location    = implode( '', $location );

			$cat_strip[ $a_req->cat_id ] = praybox_get_category( $a_req->cat_id );
			$caticon                     = $cat_strip[ $a_req->cat_id ]->cat_icon_txt;
			$catname                     = $cat_strip[ $a_req->cat_id ]->cat_name;

			if ( empty( $caticon ) ) {
				$caticon = 'https://developers.google.com/maps/documentation/javascript/examples/full/images/info-i_maps.png';
			}

			$req_list_table .= "<tr class='pb-datarow pb-" . sanitize_title( esc_attr( $catname ) ) . ' pb-catid-' . esc_attr( $a_req->cat_id ) . "'>
								<td class='pb-catimg'><img src='" . esc_url( $caticon ) . "' title='" . esc_attr( $catname ) . "'/></td>
								<td><a class='show_ginfo' href='javascript:show_ginfo( " . ( $kk++ ) . " );'>" . esc_attr( $title ) . '</a></td>
								<td>' . wp_kses( $location, array( 'br' => array() ) ) . '</td>
								<td>' . esc_attr( $submitted ) . "</td>
								<td><span class='prayed-num prayed-num-" . esc_attr( $req_id ) . "'>" . esc_attr( $num_prayers ) . "</span></td>
								<td class='input'><a data-id='" . esc_attr( $req_id ) . "' class='wppb-details-map' href='" . add_query_arg( 'req', $req_id, $permalink ) . "'>Details</a><i class='spinner'></i>
								</td></tr>";

			$map_location[] = '[' . esc_attr( $latLng[0] ) . ', ' . esc_attr( $latLng[1] ) . ", '" . esc_attr( $caticon ) . "', '" . esc_attr( $title ) . "', '" . trim( preg_replace( "/[\r\n]+/", '<br/>', wp_kses( $location, array( 'br' => array() ) ) ) ) . "', '" . esc_attr( $a_req->cat_id ) . "']";
		}
		$req_list_table .= '</table>';

		add_action(
			'wp_footer',
			function() use ( $map_location ) {
				require_once __DIR__ . '/templates/front/front_request_list_map.php';
			}
		);

		if ( $listingsperpage != 0 ) {
			$total_pages = ceil( $total_num_requests / $listingsperpage );
			if ( $total_pages != 1 ) {
				$i               = 1;
				$req_list_table .= "<div class='pagination'>Page: ";
				while ( $i <= $total_pages ) {
					if ( $page == $i ) {
						$linkclass = " class='active'";
					} else {
						$linkclass = '';
					}
					$req_list_table .= " <a href='" . esc_url( add_query_arg( 'pg', $i, $permalink ) ) . "' " . $linkclass . '>' . esc_attr( $i ) . '</a>';
					$i++;
				}
				$req_list_table .= '</div>';
			}
		}

		$req_list_table .= "<div style='clear:both;'></div>";

		if ( ! empty( $cat_strip ) ) {
			$req_list_output .= '<div class="wppb-category-switch">';
			$req_list_output .= '<a href="javascript:toggle_cats(\'all\');" title="' . esc_attr__( 'Show All' ) . '">' .
							'<img src="' . esc_url( PBX_URL . 'assets/images/favicon.png' ) . '"/>' . esc_attr__( 'Show All' ) . '</a>';

			foreach ( $cat_strip as $id => $cat ) {
				$req_list_output .= '<a href="javascript:toggle_cats(' . esc_attr( $id ) . ');" title="' . esc_attr( $cat->cat_name ) . '">' .
							'<img src="' . esc_url( $cat->cat_icon_txt ) . '"/>' . esc_attr( $cat->cat_name ) . '</a>';
			}
			$req_list_output .= '</div>';
		}
		$req_list_output .= $req_list_table . '</div>';
	}
	return $req_list_output;
}

function praybox_get_category( $cat_id ) {
	global $wpdb, $praybox_get_category;

	if ( isset( $praybox_get_category[ $cat_id ] ) ) {
		return $praybox_get_category[ $cat_id ];
	}

	$praybox_get_category[ $cat_id ] = $wpdb->get_row( 'SELECT cat_name, cat_icon_txt FROM `' . $wpdb->prefix . 'pb_category` WHERE id=' . (int) $cat_id );

	return $praybox_get_category[ $cat_id ];
}

function displayCompactRequests( $num, $permalink, $showlink ) {
	global $wpdb;

	$flag_thresh = ( ! is_null( pb_get_option( 'pb_flag_threshhold' ) ) ) ? pb_get_option( 'pb_flag_threshhold' ) : 0;

	$active_requests = $wpdb->get_results( 'SELECT id,title,body,submitted FROM ' . $wpdb->prefix . "pb_requests WHERE active='1' ORDER BY submitted DESC LIMIT 0," . $num );

	$req_list_output  = "<div id='praybox'>";
	$req_list_output .= "<div class='intro'>" . pb_get_option( 'pb_request_list_intro' ) . "<div style='clear:both;'></div></div>";

	$req_list_output .= "<table class='praybox praybox" . __LINE__ . "'>";
	$req_list_output .= "<tr class='pb-titlerow'><td>Request Title</td><td>&nbsp;</td></tr>";

	foreach ( $active_requests as $a_req ) {
		$req_id = $a_req->id;
		$title  = stripslashes( $a_req->title );
		if ( $a_req->title != '' ) {
			$title = stripslashes( $a_req->title );
		} else {
			$title = '<em>Untitled</em>';
		}
		$num_flags = howManyFlags( $req_id );

		$flag_ratio = ( $flag_thresh != 0 ) ? $num_flags / $flag_thresh : 0;

		if ( $flag_ratio < 1 ) {
			$req_list_output .= "<tr class='pb-datarow'><td>" . esc_attr( $title ) . "</td><td class='input'><a href='" . esc_url( add_query_arg( 'req', $req_id, $permalink ) ) . "'>View Details</a></td></tr>";
		}
	}
	$req_list_output .= '</table>';

	if ( $showlink == 1 ) {
		$req_list_output .= "<p align='right'><a href='" . esc_url( $permalink ) . "'>View All Requests >></a></p>";
	}

	$req_list_output .= "<div style='clear:both;'></div></div>";

	return $req_list_output;
}

function displayExpandedRequests( $page, $permalink ) {
	global $wpdb;

	$flag_thresh = ( ! is_null( pb_get_option( 'pb_flag_threshhold' ) ) ) ? pb_get_option( 'pb_flag_threshhold' ) : 0;
	if ( pb_get_option( 'pb_timeframe_display' ) == 0 ) {
		$time_condition = '';
	} else {
		$timeframe      = strtotime( '-' . pb_get_option( 'pb_timeframe_display' ) . ' days' );
		$time_condition = "AND submitted>$timeframe";
	}
	$listingsperpage = pb_get_option( 'pb_page_display' );

	$page_condition = ( $listingsperpage != 0 ) ? 'LIMIT ' . ( $page - 1 ) * $listingsperpage . ',' . $listingsperpage : '';

	$this_display_qry_from  = 'FROM ' . $wpdb->prefix . "pb_requests WHERE active='1' $time_condition ORDER BY submitted DESC $page_condition";
	$total_display_qry_from = 'FROM ' . $wpdb->prefix . "pb_requests WHERE active='1' $time_condition";

	$active_requests    = $wpdb->get_results( "SELECT id,first_name,last_name,anon,title,body,submitted $this_display_qry_from" );
	$num_requests       = $wpdb->get_var( "SELECT count(id) as cnt $this_display_qry_from" );
	$total_num_requests = $wpdb->get_var( "SELECT count(id) as cnt $total_display_qry_from" );

	$req_list_output = "<div class='intro'>" . wp_kses_post( pb_get_option( 'pb_request_list_intro' ) ) . "<div style='clear:both;'></div></div>";

	if ( $listingsperpage != 0 ) {
		$total_pages = ceil( $total_num_requests / $listingsperpage );
		if ( $total_pages != 1 ) {
			$i                = 1;
			$req_list_output .= "<div class='pagination'>Page: ";
			while ( $i <= $total_pages ) {
				if ( $page == $i ) {
					$linkclass = " class='active'";
				} else {
					$linkclass = '';
				}
				$req_list_output .= " <a href='" . add_query_arg( 'pg', $i, $permalink ) . "' $linkclass>$i</a>";
				$i++;
			}
			$req_list_output .= '</div>';
		}
	}

	$req_list_output .= "<table class='praybox praybox" . __LINE__ . "'>";
	$req_list_output .= "<tr class='pb-titlerow'><td>Request Title</td><td>Submitted By</td><td># Prayers</td><td>Date</td></tr>";

	foreach ( $active_requests as $a_req ) {
		$req_id     = $a_req->id;
		$first_name = $a_req->first_name;
		$last_name  = $a_req->last_name;
		$anon       = $a_req->anon;
		$title      = stripslashes( $a_req->title );
		if ( $a_req->title != '' ) {
			$title = stripslashes( $a_req->title );
		} else {
			$title = '<em>Untitled</em>';
		}
		$body         = prePgphOutput( $a_req->body );
		$submitted    = date( 'm-d-Y', $a_req->submitted );
		$num_prayers  = howManyPrayers( $req_id );
		$num_flags    = howManyFlags( $req_id );
		$display_name = ( $anon != 1 ) ? $first_name . ' ' . $last_name : 'Anonymous';
		$flag_ratio   = ( $flag_thresh != 0 ) ? $num_flags / $flag_thresh : 0;

		if ( $flag_ratio < 1 ) {
			$req_list_output .= "<tr class='pb-datarow'><td>" . esc_attr( $title ) . '</td><td>' . esc_attr( $display_name ) . "</td><td><span class='prayed-num prayed-num-" . esc_attr( $req_id ) . "'>" . esc_attr( $num_prayers ) . '</span></td><td>' . esc_attr( $submitted ) . '</td></tr>';
			$req_list_output .= "<tr class='pb-requestrow'><td colspan='4'>" . wp_kses_post( $body ) . '';
			$req_list_output .= "<div class='forms'>";

			$req_list_output .= "<form method='post' action='" . esc_url( $permalink ) . "'><input type='hidden' name='action' value='prayed_for' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' name='submit' class='prayed_for' data-id='" . esc_attr( $req_id ) . "' value='I Prayed For You' /><i class='spinner'></i></form>";
			$req_list_output .= "<form class='flag' method='post' action='" . esc_url( $permalink ) . "'><input type='hidden' name='action' value='flag_this_request' /><input type='hidden' name='pb_request_id' value='" . esc_attr( $req_id ) . "' /><input type='submit' name='submit' class='flag_this_request' data-id='" . esc_attr( $req_id ) . "' value='Report Abuse' /><i class='spinner'></i></form>";
			$req_list_output .= "<div style='clear:both;'></div></div>";
			$req_list_output .= '</td></tr>';
		}
	}
	$req_list_output .= '</table>';

	if ( $listingsperpage != 0 ) {
		$total_pages = ceil( $total_num_requests / $listingsperpage );
		if ( $total_pages != 1 ) {
			$i                = 1;
			$req_list_output .= "<div class='pagination'>Page: ";
			while ( $i <= $total_pages ) {
				if ( $page == $i ) {
					$linkclass = " class='active'";
				} else {
					$linkclass = '';
				}
				$req_list_output .= " <a href='" . esc_url( add_query_arg( 'pg', $i, $permalink ) ) . "' $linkclass>$i</a>";
				$i++;
			}
			$req_list_output .= '</div>';
		}
	}

	return $req_list_output;
}

function displayPraiseReports() {
	global $wpdb;
	$flag_thresh    = ( ! is_null( pb_get_option( 'pb_flag_threshhold' ) ) ) ? pb_get_option( 'pb_flag_threshhold' ) : 0;
	$praise_reports = $wpdb->get_results( 'SELECT req_id FROM ' . $wpdb->prefix . 'pb_praise_reports' );

	$praise_report_output  = "<table class='praybox' id='praisereports'>";
	$praise_report_output .= "<tr class='pb-titlerow'><td>Prayer Request</td><td>Praise Report</td></tr>";

	foreach ( $praise_reports as $praise_report ) {
		$req_id = $praise_report->req_id;

		$a_req = $wpdb->get_row( 'SELECT id,first_name,last_name,anon,closed_comment,title,body,submitted FROM ' . $wpdb->prefix . "pb_requests WHERE id='" . esc_attr( $req_id ) . "'" );

		$req_id         = $a_req->id;
		$first_name     = $a_req->first_name;
		$last_name      = $a_req->last_name;
		$anon           = $a_req->anon;
		$closed_comment = prePgphOutput( $a_req->closed_comment );
		$title          = stripslashes( $a_req->title );
		if ( $a_req->title != '' ) {
			$title = stripslashes( $a_req->title );
		} else {
			$title = '<em>Untitled</em>';
		}
		$body        = prePgphOutput( $a_req->body );
		$submitted   = date( 'm-d-Y', $a_req->submitted );
		$num_prayers = howManyPrayers( $req_id );
		$num_flags   = howManyFlags( $req_id );
		if ( $anon != 1 ) {
			$display_name = $first_name . ' ' . $last_name;
		} else {
			$display_name = 'Anonymous';
		}
		$flag_ratio = ( $flag_thresh != 0 ) ? $num_flags / $flag_thresh : 0;

		if ( $flag_ratio < 1 ) {
			$praise_report_output .= "<tr class='pb-datarow'><td>$title</td><td>Submitted By: " . esc_attr( $display_name ) . '</td></tr>';
			$praise_report_output .= "<tr class='pb-requestrow'><td>" . wp_kses_post( $body ) . '</td><td>' . esc_attr( $closed_comment ) . '</td></tr>';
		}
	}
	$praise_report_output .= '</table>';

	return $praise_report_output;
}

function getManagementUrl( $authcode ) {
	$management_permalink = get_permalink( pb_get_option( 'pb_management_page' ) );
	$management_url       = esc_url( add_query_arg( 'pbid', $authcode, $management_permalink ) );
	return $management_url;
}

function praybox_plus_register_option() {
	register_setting( 'praybox_plus_license', 'praybox_plus_license_key', 'pb_sanitize_license' );
}
add_action( 'admin_init', 'praybox_plus_register_option' );

function pb_sanitize_license( $new ) {
	$old = get_option( 'praybox_plus_license_key' );
	if ( $old && $old != $new ) {
		delete_option( 'praybox_plus_license_status' );
	}
	return $new;
}

function praybox_plus_activate_license() {
	if ( isset( $_POST['edd_license_activate'] ) ) {
		if ( ! check_admin_referer( 'praybox_plus_nonce', 'praybox_plus_nonce' ) ) {
			return;
		}
		$license    = trim( get_option( 'praybox_plus_license_key' ) );
		$api_params = array(
			'edd_action' => 'activate_license',
			'license'    => $license,
			'item_id'    => urlencode( PBX_PLUGIN_ID ),
			'item_name'  => urlencode( PBX_PLUGIN_NAME ),
			'url'        => urlencode( home_url() ),
		);
		$response   = wp_remote_get(
			add_query_arg( $api_params, PBX_STORE_URL ),
			array(
				'timeout'   => 15,
				'sslverify' => false,
			)
		);
		if ( is_wp_error( $response ) ) {
			return false;
		}
		$license_data = json_decode( wp_remote_retrieve_body( $response ) );
		update_option( 'praybox_plus_license_status', $license_data->license );
	}
}
add_action( 'admin_init', 'praybox_plus_activate_license' );

function praybox_plus_deactivate_license() {
	if ( isset( $_POST['edd_license_deactivate'] ) ) {
		if ( ! check_admin_referer( 'praybox_plus_nonce', 'praybox_plus_nonce' ) ) {
			return;
		}
		$license    = trim( get_option( 'praybox_plus_license_key' ) );
		$api_params = array(
			'edd_action' => 'deactivate_license',
			'license'    => $license,
			'item_id'    => urlencode( PBX_PLUGIN_ID ),
			'item_name'  => urlencode( PBX_PLUGIN_NAME ),
			'url'        => urlencode( home_url() ),
			'author'     => urlencode( PBX_PLUGIN_AUTHOR ),
		);
		$response   = wp_remote_get(
			add_query_arg( $api_params, PBX_STORE_URL ),
			array(
				'timeout'   => 15,
				'sslverify' => false,
			)
		);
		if ( is_wp_error( $response ) ) {
			return false;
		}

		$license_data = json_decode( wp_remote_retrieve_body( $response ) );
		if ( $license_data->license == 'deactivated' ) {
			delete_option( 'praybox_plus_license_status' );
		}
	}
}
add_action( 'admin_init', 'praybox_plus_deactivate_license' );

function praybox_plus_check_license() {
	global $wp_version;
	$license    = trim( get_option( 'praybox_plus_license_key' ) );
	$api_params = array(
		'edd_action' => 'check_license',
		'license'    => $license,
		'item_name'  => urlencode( PBX_PLUGIN_NAME ),
	);
	$response   = wp_remote_get(
		add_query_arg( $api_params, PBX_STORE_URL ),
		array(
			'timeout'   => 15,
			'sslverify' => false,
		)
	);
	if ( is_wp_error( $response ) ) {
		return false;
	}
	$license_data = json_decode( wp_remote_retrieve_body( $response ) );
	if ( $license_data->license == 'valid' ) {
		echo 'valid';
	} else {
		echo 'invalid';
	}
	exit;
}

/**
 * Obsolete;
 */
function updateOptionsAlpha() {
	// add missing options
	pb_update_option( 'pb_admin_moderation', '0' );
	pb_update_option( 'pb_timeframe_display', '0' );
	pb_update_option( 'pb_page_display', '0' );

	// reconcile old "active" field in requests table
	global $wpdb;
	$wpdb->query( 'UPDATE ' . $wpdb->prefix . "pb_requests SET active='2' WHERE closed!='0'" );

	// DEACTIVATE PB CRONS
	deactivate_pb_crons();
	// REACTIVATE PB CRONS
	setup_pb_crons();
}

function pb_option_list() {
	$arr                            = array();
	$arr['pb_management_page']      = '1';
	$arr['pb_listings_page']        = '1';
	$arr['pb_flag_threshhold']      = '3';
	$arr['pb_google_maps']          = '';
	$arr['pb_limit_chars']          = 0;
	$arr['pb_request_form_intro']   = 'Fill out the form below with details about your prayer request.';
	$arr['pb_request_list_intro']   = 'When you pray for one of the requests below, be sure to click on the I prayed for you button so that we can let the requestor know how many times their request has been lifted up.';
	$arr['pb_daily_email_disabled'] = 0;
	$arr['pb_email_subject']        = 'You Have Been Prayed For';
	$arr['pb_reply_to_email']       = 'no-reply@mydomain.com';
	$arr['pb_email_prefix']         = 'Greetings,';
	$arr['pb_email_suffix']         = 'God Bless,The Staff';
	$arr['pb_send_notify_checkbox'] = '0';
	$arr['pb_send_notify_hours']    = '0';
	$arr['pb_send_notify_email']    = 'test@email.com';
	$arr['pb_admin_moderation']     = '0';
	$arr['pb_timeframe_display']    = '0';
	$arr['pb_page_display']         = '0';
	$arr['pb_turing_test_question'] = '';
	$arr['pb_turing_test_answer']   = '';

	return $arr;
}

/**
 * On activate, dont override old values; unless list has changed.
 */
function pb_add_options() {
	$pb_options = pb_get_options();
	$pb_list    = pb_option_list();
	if ( empty( $pb_options ) || count( $pb_options ) != count( $pb_list ) ) {
		update_option( 'pb_option', $pb_list );
	}
	return $pb_options;
}
function pb_get_option( $opt = '' ) {
	global $get_pb_option;

	if ( empty( $get_pb_option ) ) {
		$get_pb_option = pb_get_options();
	}
	if ( array_key_exists( $opt, $get_pb_option ) ) {
		return $get_pb_option[ $opt ];
	} else {
		return false;
	}
}

function pb_get_options() {
	$pb_option = get_option( 'pb_option' );
	if ( empty( $pb_option ) ) {
		$pb_option = array(); // pb_add_options();
	}
	return $pb_option;
}

function pb_delete_options_cache() {
	global $get_pb_option;
	$get_pb_option = array();
	unset( $get_pb_option );
}

function pb_update_option( $key, $value ) {
	$arr       = pb_option_list();
	$pb_option = pb_get_options();
	if ( array_key_exists( $key, $arr ) ) {
		if ( ! is_array( $value ) ) {
			$pb_option[ $key ] = trim( sanitize_textarea_field( wp_unslash( $value ) ) );
		} else {
			$pb_option[ $key ] = $value;
		}
		update_option( 'pb_option', $pb_option );
	} else {
		die( 'Updating unknown key' . trim( sanitize_textarea_field( wp_unslash( $key ) ) ) );
	}
	return get_option( 'pb_option' );
}

// ======================
add_action( 'prayer_gap', 'do_gap_check' );
add_action( 'prayer_daily_emails', 'send_daily_emails' );

function setup_pb_crons() {
	wp_schedule_event( time(), 'hourly', 'prayer_gap' );
	wp_schedule_event( time(), 'daily', 'prayer_daily_emails' );
}

function deactivate_pb_crons() {
	wp_clear_scheduled_hook( 'prayer_gap' );
	wp_clear_scheduled_hook( 'prayer_daily_emails' );
}

function do_gap_check() {
	global $wpdb;
	$gap              = pb_get_option( 'pb_send_notify_hours' );
	$gap_email        = pb_get_option( 'pb_send_notify_email' );
	$pb_listings_page = get_permalink( pb_get_option( 'pb_listings_page' ) );

	if ( $gap != 0 ) {

		$prayedfor_results = $wpdb->get_results( 'SELECT request_id FROM ' . $wpdb->prefix . 'pb_prayedfor GROUP BY request_id' );
		foreach ( $prayedfor_results as $prayedfor_result ) {
			$prayedfor_ids[] = $prayedfor_result->request_id;
		}
		$requests_results = $wpdb->get_results( 'SELECT id FROM ' . $wpdb->prefix . "pb_requests WHERE active='1'" );
		foreach ( $requests_results as $requests_result ) {
			$request_ids[] = $requests_result->id;
		}

		$unprayed_ids = array_diff( $request_ids, $prayedfor_ids );
		$gap_time     = strtotime( '- ' . $gap . ' hours' );

		foreach ( $unprayed_ids as $upid ) {
			$unprayed_details = $wpdb->get_row( 'SELECT title,submitted FROM ' . $wpdb->prefix . "pb_requests WHERE id='" . esc_attr( $upid ) . "'" );
			$title            = stripslashes( $unprayed_details->title );
			$submitted        = $unprayed_details->submitted;
			if ( $submitted < $gap_time ) {
				$unprayed_gap_items .= '- ' . $title . "\n";
			}
		}

		if ( $unprayed_gap_items != '' ) {
			$email_message .= "This is an automated message from your RS-PrayBox+ WordPress plugin. Prayer requests have been submitted with the following titles and have not been prayed for in the time you have designated:\n\n";
			$email_message .= $unprayed_gap_items;
			$email_message .= "\nYou will continue to receive these alerts every hour until these items have been prayed for or are removed. If you would like to stop receiving these messages, set your Initial Prayer Gap setting to 0.\n\nTo pray for these requests now, click here: $pb_listings_page";

			wp_mail( $gap_email, 'Prayer Request Plugin Gap Alert', $email_message );
		}
	}
}

function send_daily_emails() {
	if ( pb_get_option( 'pb_daily_email_disabled' ) == '1' ) {
		return false;
	} else {
		global $wpdb;

		$onedayago     = strtotime( '-1 day' );
		$daily_prayers = $wpdb->get_results( 'SELECT request_id FROM ' . $wpdb->prefix . "pb_prayedfor WHERE prayedfor_date > ' " . esc_attr( $onedayago ) . "' GROUP BY request_id" );
		if ( empty( $daily_prayers ) ) {
			return false;
		}

		foreach ( $daily_prayers as $prayer ) {
			$request_id     = $prayer->request_id;
			$num_prayers    = $wpdb->get_var( 'SELECT count(id) as cnt FROM ' . $wpdb->prefix . "pb_prayedfor WHERE prayedfor_date > '" . esc_attr( $onedayago ) . "'  AND request_id=" . esc_attr( $request_id ) );
			$prayer_request = $wpdb->get_row( 'SELECT first_name, last_name, email, title, notify, authcode FROM ' . $wpdb->prefix . "pb_requests WHERE id='" . esc_attr( $request_id ) . "' AND active='1' AND notify='1'" );

			if ( $prayer_request != null ) {
				$first_name     = $prayer_request->first_name;
				$last_name      = $prayer_request->last_name;
				$email          = $prayer_request->email;
				$title          = $prayer_request->title;
				$notify         = $prayer_request->notify;
				$authcode       = $prayer_request->authcode;
				$management_url = getManagementUrl( $authcode );
				$site_name      = get_bloginfo( 'name' );
				$email_from     = pb_get_option( 'pb_reply_to_email' );
				$email_subject  = pb_get_option( 'pb_email_subject' );
				$email_message  = pb_get_option( 'pb_email_prefix' );
				$listings_page  = get_permalink( pb_get_option( 'pb_listings_page' ) );
				$email_message .= "\n\nYour prayer request titled \"$title\" has been lifted up $num_prayers times in the past 24 hours. If you would like to edit your prayer request or submit a praise report for an answered prayer, click here: $management_url\n\nYou will receive an email at the end of each day that your prayer request is lifted up to the Lord letting you know how many times you were prayed for that day.\n\nIf you would like to view your prayer request along with other prayer requests that have been posted, click here: $listings_page\n\n";
				$email_message .= pb_get_option( 'pb_email_suffix' );
				$headers[]      = "Reply-To:$site_name <{$email_from}>";
				$headers[]      = "From:$site_name <{$email_from}>";

				wp_mail( $email, $email_subject, $email_message, $headers );
			}
		}
	}
}

// ============
function praybox_get_country_list() {
	$country = array(
		'United States',
		'Afghanistan',
		'Aland Islands',
		'Albania',
		'Algeria',
		'American Samoa',
		'Andorra',
		'Angola',
		'Anguilla',
		'Antarctica',
		'Antigua And Barbuda',
		'Argentina',
		'Armenia',
		'Aruba',
		'Australia',
		'Austria',
		'Azerbaijan',
		'Bahamas',
		'Bahrain',
		'Bangladesh',
		'Barbados',
		'Belarus',
		'Belgium',
		'Belize',
		'Benin',
		'Bermuda',
		'Bhutan',
		'Bolivia',
		'Bosnia And Herzegovina',
		'Botswana',
		'Bouvet Island',
		'Brazil',
		'British Indian Ocean Territory',
		'Brunei Darussalam',
		'Bulgaria',
		'Burkina Faso',
		'Burundi',
		'Cambodia',
		'Cameroon',
		'Canada',
		'Cape Verde',
		'Cayman Islands',
		'Central African Republic',
		'Chad',
		'Channel Islands',
		'Chile',
		'China',
		'Christmas Island',
		'Cocos (Keeling) Islands',
		'Colombia',
		'Comoros',
		'Congo',
		'Congo The Dem. Rep. Of The',
		'Cook Islands',
		'Costa Rica',
		'Cote Divoire',
		'Croatia',
		'Cuba',
		'Cyprus',
		'Czech Republic',
		'Denmark',
		'Djibouti',
		'Dominica',
		'Dominican Republic',
		'East Timor',
		'Ecuador',
		'Egypt',
		'El Salvador',
		'Equatorial Guinea',
		'Eritrea',
		'Estonia',
		'Ethiopia',
		'Falkland Islands (Malvinas)',
		'Faroe Islands',
		'Fiji',
		'Finland',
		'France',
		'French Guiana',
		'French Polynesia',
		'French Southern Territories',
		'Gabon',
		'Gambia',
		'Georgia',
		'Germany',
		'Ghana',
		'Gibraltar',
		'Greece',
		'Greenland',
		'Grenada',
		'Guadeloupe',
		'Guam',
		'Guatemala',
		'Guersney',
		'Guinea',
		'Guinea-Bissau',
		'Guyana',
		'Haiti',
		'Heard Island And Mcdonald Islands',
		'Holy See (Vatican City State)',
		'Honduras',
		'Hong Kong',
		'Hungary',
		'Iceland',
		'India',
		'Indonesia',
		'Iran Islamic Republic Of',
		'Iraq',
		'Ireland',
		'Isle of Man',
		'Israel',
		'Italy',
		'Jamaica',
		'Japan',
		'Jersey',
		'Jordan',
		'Kazakstan',
		'Kenya',
		'Kiribati',
		'Korea Democratic Peoples Republic',
		'Kuwait',
		'Kyrgyzstan',
		'Lao Peoples Democratic Republic',
		'Latvia',
		'Lebanon',
		'Lesotho',
		'Liberia',
		'Libya',
		'Libyan Arab Jamahiriya',
		'Liechtenstein',
		'Lithuania',
		'Luxembourg',
		'Macau',
		'Macedonia',
		'Madagascar',
		'Malawi',
		'Malaysia',
		'Maldives',
		'Mali',
		'Malta',
		'Marshall Islands',
		'Martinique',
		'Mauritania',
		'Mauritius',
		'Mayotte',
		'Mexico',
		'Micronesia Federated States Of',
		'Moldova Republic Of',
		'Monaco',
		'Mongolia',
		'Montenegro',
		'Montserrat',
		'Morocco',
		'Mozambique',
		'Myanmar',
		'Namibia',
		'Nauru',
		'Nepal',
		'Netherlands',
		'Netherlands Antilles',
		'New Caledonia',
		'New Zealand',
		'Nicaragua',
		'Niger',
		'Nigeria',
		'Niue',
		'Norfolk Island',
		'Northern Mariana Islands',
		'Norway',
		'Oman',
		'Pakistan',
		'Palau',
		'Palestinian Territory Occupied',
		'Panama',
		'Papua New Guinea',
		'Paraguay',
		'Peru',
		'Philippines',
		'Pitcairn',
		'Poland',
		'Portugal',
		'Puerto Rico',
		'Qatar',
		'Reunion',
		'Romania',
		'Russia',
		'Russian Federation',
		'Rwanda',
		'Saint Helena',
		'Saint Kitts And Nevis',
		'Saint Lucia',
		'Saint Pierre And Miquelon',
		'Saint Vincent And The Grenadines',
		'Samoa',
		'San Marino',
		'Sao Tome And Principe',
		'Saudi Arabia',
		'Senegal',
		'Serbia',
		'Serbia &amp; Montenegro',
		'Seychelles',
		'Sierra Leone',
		'Singapore',
		'Slovakia',
		'Slovenia',
		'Solomon Islands',
		'Somalia',
		'South Africa',
		'South Georgia / South Sandwich Islands',
		'South Korea',
		'Spain',
		'Sri Lanka',
		'Sudan',
		'Suriname',
		'Svalbard And Jan Mayen',
		'Swaziland',
		'Sweden',
		'Switzerland',
		'Syrian Arab Republic',
		'Taiwan',
		'Tajikistan',
		'Tanzania United Republic Of',
		'Thailand',
		'Timor-Leste',
		'Togo',
		'Tokelau',
		'Tonga',
		'Trinidad And Tobago',
		'Tunisia',
		'Turkey',
		'Turkmenistan',
		'Turks And Caicos Islands',
		'Tuvalu',
		'Uganda',
		'Ukraine',
		'United Arab Emirates',
		'United Kingdom',
		'United States',
		'United States Minor Outlying Islands',
		'Uruguay',
		'Uzbekistan',
		'Vanuatu',
		'Venezuela',
		'Vietnam',
		'Virgin Islands British',
		'Virgin Islands U.S.',
		'Wallis And Futuna',
		'Western Sahara',
		'Yemen',
		'Yugoslavia',
		'Zambia',
		'Zimbabwe',
	);

	return $country;
}

function praybox_get_country_dropdown( $selected = '' ) {
	$countries = praybox_get_country_list();

	$html = '<option value="">Select one</option>' . "\n";
	foreach ( $countries as $country ) {
		$html .= '<option value="' . esc_attr( $country ) . '" ' . selected( $country, $selected, false ) . '>' . esc_attr( $country ) . '</option>' . "\n";
	}

	return $html;
}

function praybox_get_category_list() {
	global $wpdb;

	$table_name = $wpdb->prefix . 'pb_category';
	return $wpdb->get_results( 'SELECT id, cat_name FROM `' . $table_name . '` WHERE 1 = 1 ORDER BY cat_name' );
}
function praybox_get_category_dropdown( $cat_id ) {
	global $wpdb;

	$results = praybox_get_category_list();

	$table_name = $wpdb->prefix . 'pb_category';
	$results    = $wpdb->get_results( 'SELECT id, cat_name FROM `' . $table_name . '` WHERE 1 = 1 ORDER BY cat_name' );

	$html = '<option value="">Select one</option>' . "\n";
	foreach ( $results as $row ) {
		$html .= '<option value="' . esc_attr( $row->id ) . '" ' . selected( $row->id, $cat_id, false ) . '>' . esc_attr( $row->cat_name ) . '</option>' . "\n";
	}
	return $html;
}

if ( ! function_exists( 'pp' ) ) {
	function pp( $arr ) {
		echo '<pre>' . print_r( $arr, true ) . '</pre>';
	}
}

function praybox_log( $func, $line, $str ) {
	$string = '[' . current_time( 'mysql' ) . '] ' . esc_attr( $func ) . ': ' . esc_attr( $line ) . ': ' . esc_attr( $str );
	if ( isset( $_GET['v'] ) ) {
		echo '<br/>' . esc_attr( $string );
	}
	file_put_contents( __DIR__ . '/log.txt', "\n" . $string, FILE_APPEND );
}
