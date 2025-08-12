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
<h1 class="wp-heading-inline"><?php esc_attr_e( 'RS-PrayBox+ Categories', 'praybox-plus' ); ?></h1>
<hr class="wp-header-end">
<?php

if( ! empty( $err ) )
{
?>
<div class="notice notice-error"><p><b><?php _e('Error: ', 'pb_lang')?></b><?php echo esc_attr( $err );?></p></div>
<?php
}

if( ! empty( $msg ) )
{
?>
<div class="notice notice-success"><p><?php echo esc_attr( $msg )?></p></div>
<?php
}
?>

<div id="col-container">

<div id="col-right">
<div class="col-wrap">

<form id="posts-filter" method="post" action="<?php echo admin_url('admin.php?page=pb_map_categories'); ?>">
<input type="hidden" name="call" value="reorder" />
<?php wp_nonce_field( 'order-pb' ); ?>
<table class="wp-list-table widefat fixed striped tags">
	<thead>
	<tr>
		<th scope='col' id='cat_id' class='manage-column column-cat_id'  style=""><span>ID</span></th>
		<th scope='col' id='cat_name' class='manage-column column-cat_name'  style=""><span>Name</span></th>
		<th scope='col' id='cat_image' class='manage-column column-cat_image'  style=""><span>Image</span></th>
		<th scope='col' id='pb_action' class='manage-column column-posts'  style=""><span>Actions</span></th>
	</tr>
	</thead>
	<tfoot>
	<tr>
		<th scope='col' id='cat_id' class='manage-column column-cat_id'  style=""><span>ID</span></th>
		<th scope='col' id='cat_name' class='manage-column column-cat_name'  style=""><span>Name</span></th>
		<th scope='col' id='cat_image' class='manage-column column-cat_image'  style=""><span>Image</span></th>
		<th scope='col' id='pb_action' class='manage-column column-posts'  style=""><span>Actions</span></th>
	</tr>
	</tfoot>
	<tbody id="the-list" data-wp-lists='list:pb_map_categories'>
	<?php
		$i = 1;
		if( ! empty( $results ) ) {
			foreach( $results as $result ) {
				$j = ( $j == ' class="alternate"'? '' : ' class="alternate"');
	?>
	    	<tr valign="top" id="tr-<?php echo $result->id; ?>" <?php echo $j; ?>>
			<td scope="col"><?php echo $result->id; ?></td>
			<td><?php echo $result->cat_name;?></td>
			<td><img src="<?php echo $result->cat_icon_txt;?>" border="0" width="18"/></td>
			<td>  <a href="<?php echo admin_url('admin.php?page=pb_map_categories&call2=edit&id='.$result->id.'')?>" title="<?php _e('Edit', 'pb_lang')?>"><i class="dashicons dashicons-edit"></i></a> &nbsp; &nbsp;
				<a href="<?php echo admin_url('admin.php?page=pb_map_categories&call2=delete&id='.$result->id.'')?>" onclick="javascript:return doDelete('<?php echo $result->id?>')" title="<?php _e('Delete', 'pb_lang')?>"><i class="dashicons dashicons-trash"></i></a>
			</td>
		</tr>
	<?php
		}}
	?>
	</tbody>
	</table>

<br class="clear" />
</form>

</div>
</div><!-- /col-right -->

<div id="col-left">
<div class="col-wrap">


<div class="form-wrap">
<h3><?php if( $id == 0 ) { _e('Add New Category'); } else { _e('Edit Category'); }?></h3>
<form id="add_pb_cat" method="post" action="<?php echo admin_url('admin.php?page=pb_map_categories'); ?>" class="validate" enctype='multipart/form-data'>
<input type="hidden" name="call" value="save" />
<input type="hidden" name="id" value="<?php echo $edit_results->id; ?>" />
<?php wp_nonce_field( 'add-pb' ); ?>

<div class="form-field form-required term-name-wrap">
	<label for="cat_name"><strong><?php _e('Name');?></strong></label>
	<input name="cat_name" id="cat_name" type="text" value="<?php echo esc_attr( $edit_results->cat_name ); ?>" size="40" aria-required="true" />
	<p><?php _e('The name of the category')?></p>
</div>

<div class="form-field term-icon-wrap">
	<label for="cat_icon_txt"><strong><?php _e('Icon');?></strong></label>
	<div><?php _e('Upload Image: ','pb_lang');?></div>
	<input name="cat_icon_file" id="cat_icon_file" type="file" value="" size="40" aria-required="true" />
	<br/><div><strong><?php _e(' - OR - ','pb_lang');?></strong></div><br/>
	<div><?php _e('Enter Image URL: ','pb_lang');?></div>
	<input name="cat_icon_txt" id="cat_icon_txt" type="text" value="<?php echo esc_url( $edit_results->cat_icon_txt ); ?>" size="40" aria-required="true" />
	<?php echo $this->pb_iconpicker();?>
	<p><?php _e('The Icon for the category')?></p>
</div>

<p class="submit"><input type="submit" name="submit" id="submit" class="button button-primary" value="<?php _e('Save Category');?>"  /></p></form></div>

</div>
</div><!-- /col-left -->

</div><!-- /col-container -->
<script>
if ( typeof jQuery == "function" ) {
jQuery(document).ready( function($){
	stillthere = false;
	mytime = null;

	function pb_removefloat( camp_id ) {
		mytime = window.setTimeout( function(){ 
			if( stillthere == false ) {
				$("#pb_add_icon_div").removeClass('pb_add_iconfloat');
			} else {
				window.clearTimeout( mytime );
				pb_removefloat( camp_id );
			}
		}, 1000 );
	}

	$("#pb_add_icon").click( function(){
		$("#pb_add_icon_div").addClass('pb_add_iconfloat');
		stillthere = true;
		pb_removefloat();
	});

	$("#pb_add_icon_div").mouseleave( function(){
		stillthere = false;
	});

	$("#pb_add_icon_div").mouseenter( function(){
		stillthere = true;
	});

	$("#pb_add_icon").mouseleave( function(){
		stillthere = false;
	});
	$("#pb_add_icon_div a").click( function() {
		$("#cat_icon_txt").val( $(this).find('img').attr('src') );
		$("#pb_add_icon_div").removeClass('pb_add_iconfloat');
	});
});
}
</script>
</div><!-- /wrap -->

	<!-- ==================== -->
	<?php
