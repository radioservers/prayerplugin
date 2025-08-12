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
<h1 class="wp-heading-inline"><?php esc_attr_e( 'RS-PrayBox+ Pending Prayer Request List', 'praybox-plus' ); ?></h1>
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

		<?php include 'edit_request_form.php'; ?>

		<h3>Pending Prayer Requests</h3>
		
		<table class="pbxdata">
		<tr class="headrow"><td>ID</td><td>First/Last/Email</td><td width="250">Prayer Request</td><td>IP</td><td>Posted</td><td># Prayers</td><td>&nbsp;</td></tr>
		
		<?php
		echo getRequestList( 'pending' );
		?>
		</table>

	<hr class="clear" />

	</div><!-- /post-body-content -->
	</div><!-- /post-body -->
	<br class="clear" />
	</div><!-- /poststuff -->
</div><!-- /wrap --><br/>
