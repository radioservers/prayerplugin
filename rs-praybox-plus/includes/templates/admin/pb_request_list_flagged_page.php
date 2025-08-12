<?php
/**
 * License Template
 *
 * @package - Wp_PrayboxPlus
 *
 * @class Wp_PrayboxPlus_Admin::pb_license_page()
 */

defined( 'ABSPATH' ) || die( 'Silence ' );

?>
<div class="wrap">
<h1 class="wp-heading-inline"><?php esc_attr_e( 'RS-PrayBox+ Flagged Prayer Requests', 'praybox-plus' ); ?></h1>
<hr class="wp-header-end">
		<?php if ( ! empty( $msg ) ) {
			?>
			<div class="notice notice-success"><p><?php echo esc_attr( $msg ); ?></p></div>
		<?php } ?>
		<?php if ( ! empty( $err ) ) {
			?>
			<div class="notice notice-error"><p><?php echo esc_attr( $err ); ?></p></div>
		<?php } ?>

<div id="poststuff">
	<div id="post-body" class="metabox-holder columns-1">
	<div id="post-body-content">

		<table class="pbxdata">
		<tr class="headrow"><td>ID</td><td>First/Last/Email</td><td>Title</td><td width="300">Body</td><td>IP Address</td><td>Date Posted</td><td># Times Flagged</td><td>&nbsp;</td></tr>
		
		<?php
		if ( ! empty( $flags ) ) {
			foreach ( $flags as $flag ) {
				$req_id    = $flag->request_id;
				$num_flags = howManyFlags( $req_id );

				$request = $wpdb->get_row( 'SELECT first_name,last_name,email,title,body,ip_address,submitted FROM ' . $wpdb->prefix . "pb_requests WHERE id='$req_id'" );

				$first_name = $request->first_name;
				$last_name  = $request->last_name;
				$email      = $request->email;
				$title      = stripslashes( $request->title );
				$body       = prePgphOutput( $request->body );
				$ip         = $request->ip_address;
				$submitted  = date( 'm-d-y', $request->submitted );

				echo "<tr class='datarow'><td>$req_id</td><td>$first_name $last_name<br />$email</td><td>$title</td><td>$body</td><td>$ip</td><td>$submitted</td><td>$num_flags</td><td align='center'>";
				echo "<form method='post'><input type='hidden' name='action' value='remove_request' /><input type='hidden' name='pb_request_id' value='$req_id' /><input type='submit' class='button-secondary' value='Remove Request' /></form>";
				echo "<form method='post'><input type='hidden' name='action' value='clear_flags' /><input type='hidden' name='pb_request_id' value='$req_id' /><input type='submit' class='button-secondary' value='Clear Flags' /></form>";
				echo "<form method='post'><input type='hidden' name='action' value='remove_ban' /><input type='hidden' name='pb_request_id' value='$req_id' /><input type='hidden' name='pb_ip_address' value='$ip' /><input type='submit' class='button-secondary' value='Remove and Ban IP' /></form>";
				echo '</td></tr>';
			}
		}
		?>
		</table>

	<hr class="clear" />

	</div><!-- /post-body-content -->
	</div><!-- /post-body -->
	<br class="clear" />
	</div><!-- /poststuff -->
</div><!-- /wrap --><br/>
