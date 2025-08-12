<?php
defined( 'ABSPATH' ) or die( 'Silence' );

$req_limit_maxlength = ( pb_get_option( 'pb_limit_chars' ) > 0 ) ? "maxlength='" . pb_get_option( 'pb_limit_chars' ) . "'" : '';
$req_limit_span      = ( pb_get_option( 'pb_limit_chars' ) > 0 ) ? "<br /><span class='limit-note'>Limit " . pb_get_option( 'pb_limit_chars' ) . '</span>' : '';

$show_form = false;

if ( isset( $_POST['action'] ) && $_POST['action'] == 'edit_request' ) {
	$req_id    = trim( sanitize_text_field( wp_unslash( $_POST['pb_request_id'] ) ) );
	$result    = $wpdb->get_row( 'SELECT * FROM ' . $wpdb->prefix . "pb_requests WHERE id=" . (int) $req_id );
	$show_form = true;
} elseif ( ! empty( $_GET['call'] ) && 'add-prayer' == trim( $_GET['call'] ) ) {
	// Add.
	$result               = array();
	$result['first_name'] = '';
	$result['last_name']  = '';
	$result['email']      = '';
	$result['title']      = '';
	$result['body']       = '';
	$result['cat_id']     = '';
	$result['country']    = '';
	$result['address']    = '';
	$result['city']       = '';
	$result['zip']        = '';
	$result['state']      = '';
	$result['googlevars'] = '';
	$result['closed']     = '';

	$result['closed_comment'] = '';
	$result = (object) $result;
	$show_form = true;
}

if ( false !== $show_form ) {
	$get = ( in_array( trim( $_GET['page'] ), array( 'pb_request_list_active', 'pb_praise_reports' ) ) ? trim( $_GET['page'] ) : 'pb_request_list_active' );
	?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=' . esc_attr( $get ) ) ); ?>">
<?php wp_nonce_field( 'wppb-settings' ); ?>
<input type="hidden" name="action" value="edit_request_exec" />
<input type="hidden" name="pb_request_id" value="<?php echo esc_attr( $req_id ); ?>" />

	<table class="form-table">
		<tr valign="top">
		<th scope="row">First Name</th>
		<td><input type="text" name="first_name" value="<?php echo esc_attr( $result->first_name ); ?>" /></td>
		</tr>

		<tr valign="top">
		<th scope="row">Last Name</th>
		<td><input type="text" name="last_name" value="<?php echo esc_attr( $result->last_name ); ?>" /></td>
		</tr>

		<tr valign="top">
		<th scope="row">Email Address</th>
		<td><input type="text" name="email" value="<?php echo esc_attr( $result->email ); ?>" /></td>
		</tr>

		<tr valign="top">
		<th scope="row">Request Title</th>
		<td><input type="text" name="title" value="<?php echo esc_attr( $result->title ); ?>" /></td>
		</tr>

		<tr valign="top">
		<th scope="row">Request Body<?php echo esc_attr( $req_limit_span ); ?></th>
		<td><textarea name="body" <?php echo esc_attr( $req_limit_maxlength ); ?> ><?php echo esc_attr( $result->body ); ?></textarea></td>
		</tr>

		<tr valign="top">
		<th scope="row">Category</th>
		<td><select name="cat_id" id="cat_id"><?php echo praybox_get_category_dropdown( $result->cat_id ); ?></select></td>
		</tr>

		<tr valign="top">
		<th scope="row">Country</th>
		<td><select name="country" id="pb-country"><?php echo praybox_get_country_dropdown( $result->country ); ?></select></td>
		</tr>

		<tr valign="top">
		<th scope="row">Address</th>
		<td><input type="text" name="address" id="pb-address" value="<?php echo esc_attr( $result->address ); ?>" /></td>
		</tr>

		<tr valign="top">
		<th scope="row">City</th>
		<td><input type="text" name="city" id="pb-city" value="<?php echo esc_attr( $result->city ); ?>" /></td>
		</tr>

		<tr valign="top">
		<th scope="row">Zip</th>
		<td><input type="text" name="zip" id="pb-zip" value="<?php echo esc_attr( $result->zip ); ?>" /></td>
		</tr>

		<tr valign="top">
		<th scope="row">State</th>
		<td><input type="text" name="state" id="pb-state" value="<?php echo esc_attr( $result->state ); ?>" /></td>
		</tr>

	</table>
	<?php require __DIR__.'/edit_request_form_map.php'; ?>

	<table class="form-table">
	<tr><td class='label'>&nbsp;</td><td class='checkbox'><input type='checkbox' name='pbx_closed' value='on' <?php echo ( ! empty( $result->closed ) ? ' checked="checked"' : '' ); ?>/> I would like to close this prayer request.</td></tr>
	<tr><td class='label'>Praise Report:</td><td class='input'><textarea name='pbx_closed_comment'><?php echo wp_kses_post( $result->closed_comment ); ?></textarea></td></tr>
	</table>

	<p class="submit">
	<input type="submit" class="button button-primary" value="<?php _e( 'Save' ); ?>" />
	<input type="button" class="button button-secondary" value="<?php _e( 'Cancel' ); ?>" onclick="javascript:location.reload();" ahref='<?php echo esc_url( admin_url( 'admin.php?page=pb_request_list_active' ) ); ?>'" />
	</p>

</form>
	<?php
}
