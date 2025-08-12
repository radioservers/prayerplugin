<?php
/**
 * Banned IP Addresses Template
 *
 * @package - Wp_PrayboxPlus
 *
 * @class Wp_PrayboxPlus_Admin::pb_bannedips_page()
 */

defined( 'ABSPATH' ) || die( 'Silence ' );

?>
<div class="wrap">
<h1 class="wp-heading-inline"><?php esc_attr_e( 'RS-PrayBox+ Banned IP Addresses', 'praybox-plus' ); ?></h1>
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
		<tr class="headrow"><td>ID</td><td>IP Address</td><td>Date Banned</td><td>Reason</td><td>&nbsp;</td></tr>
		<?php
		if ( ! empty( $bannedips ) ) {
			foreach ( $bannedips as $bip ) {
				$id     = $bip->id;
				$ip     = $bip->ip_address;
				$date   = date( 'm-d-y', $bip->banned_date );
				$reason = $bip->reason;

				echo "<tr class='datarow'><td>$id</td><td>$ip</td><td>$date</td><td>$reason</td><td align='center'>";
				echo "<form method='post'><input type='hidden' name='action' value='unban_ip' />
					<input type='hidden' name='banned_id' value='$id' />
					<input type='submit' class='button-secondary' value='Unban IP' />
					</form>";

				echo '</td></tr>';
			}
		} else {
			echo "<tr class='empty'><td colspan='5'>No Rows Found</td></tr>";
		}
		?>
		</table>

	<hr class="clear" />

	</div><!-- /post-body-content -->
	</div><!-- /post-body -->
	<br class="clear" />
	</div><!-- /poststuff -->
</div><!-- /wrap --><br/>
