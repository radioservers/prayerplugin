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
<h1 class="wp-heading-inline"><?php esc_attr_e( 'RS-PrayBox+ Active Prayer Request List', 'praybox-plus' ); ?></h1>
<a href="<?php echo esc_url( add_query_arg( 'call', 'add-prayer', admin_url( 'admin.php?page=pb_request_list_active' ) ) ); ?>" class="page-title-action">Add New</a>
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

		<h3>Active Prayer Requests <span class="praybox-edit"><a href="javascript:;" class="praybox-remove-checked">Remove Checked</a><i style="float:unset;" class="spinner"></i></span></h3>
		<table class="pbxdata">
		<tr class="headrow"><td><input type="checkbox" class="praybox-all-checkboxes" /></td><td>ID</td><td>First/Last/Email</td><td width="250">Prayer Request</td><td>IP</td><td>Posted</td><td># Prayers</td><td>&nbsp;</td></tr>
		
		<?php
		echo getRequestList( 'active', 1 );
		?>
		</table>

	<hr class="clear" />

	</div><!-- /post-body-content -->
	</div><!-- /post-body -->
	<br class="clear" />
	</div><!-- /poststuff -->
</div><!-- /wrap --><br/>
