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
<h1 class="wp-heading-inline"><?php esc_attr_e( 'RS-PrayBox+ License Activation', 'praybox-plus' ); ?></h1>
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

			<form method="post" action="options.php">
		
			<?php settings_fields( 'praybox_plus_license' ); ?>

			<table class="form-table">
				<tbody>
					<tr valign="top">	
						<th scope="row" valign="top">
							<?php _e( 'License Key' ); ?>
						</th>
						<td>
							<input id="praybox_plus_license_key" name="praybox_plus_license_key" type="text" class="regular-text" value="<?php esc_attr_e( $license ); ?>" />
							<label class="description" for="praybox_plus_license_key"><?php _e( 'Enter your license key' ); ?></label>
						</td>
					</tr>
					<?php if ( false !== $license ) { ?>
						<tr valign="top">	
							<th scope="row" valign="top">
								<?php _e( 'Activate License' ); ?>
							</th>
							<td>
								<?php if ( $status !== false && $status == 'valid' ) { ?>
									<span style="color:green;"><?php _e( 'active' ); ?></span>
									<?php wp_nonce_field( 'praybox_plus_nonce', 'praybox_plus_nonce' ); ?>
									<input type="submit" class="button-secondary" name="edd_license_deactivate" value="<?php _e( 'Deactivate License' ); ?>"/>
									<?php
								} else {
									wp_nonce_field( 'praybox_plus_nonce', 'praybox_plus_nonce' );
									?>
									<input type="submit" class="button-secondary" name="edd_license_activate" value="<?php _e( 'Activate License' ); ?>"/>
								<?php } ?>
							</td>
						</tr>
					<?php } ?>
				</tbody>
			</table>	
			<?php submit_button(); ?>
		
		</form>

	<hr class="clear" />

	</div><!-- /post-body-content -->
	</div><!-- /post-body -->
	<br class="clear" />
	</div><!-- /poststuff -->
</div><!-- /wrap --><br/>
