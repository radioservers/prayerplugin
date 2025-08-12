<?php
/**
 * License Template
 *
 * @package - Wp_PrayboxPlus
 *
 * @class Wp_PrayboxPlus_Admin::pb_license_page()
 */

defined( 'ABSPATH' ) || die( 'Silence ' );

ob_start();
?>
<style>
a#pb_add_icon{ text-decoration: none; position: relative;}
#pb_add_iconwrap {position:relative; top:0; left:0; width:20em; display:inline;}
#pb_add_icon_div {margin:0; padding:8px 10px; display:none; position: absolute; white-space:nowrap; box-shadow:0px 0px 10px #999; -moz-box-shadow:0px 0px 10px #999; -webkit-box-shadow:0px 0px 10px #999; border-radius:3px 3px 3px 3px; -moz-border-radius:3px; -webkit-border-radius:3px;}
#pb_add_icon_div.pb_add_iconfloat{ position:absolute; lef:31%;botto:20em; left:2em; bottom:-5em; z-index:9999999; display:block!important; margin-left: 0;margin-to: 0; z-index:99999; background:#ffffff; border:1px solid #cccccc; color:#6c6c6c;}
#pb_add_icon_div img{ padding:2px; width:18px;border:1px solid #fff;}
#pb_add_icon_div img:hover{ border:1px solid #aaa;}
a#pb_add_icon span a{margin:0; padding:0 3px; vertical-align:bottom;}
#cat_icon_txt{width:85%!important;}
</style>
	<div id="pb_add_iconwrap">
	<a href="javascript:;" id="pb_add_icon" title="<?php _e('Select Icon','pb_lang');?>"><i class="dashicons dashicons-format-gallery"></i></a>&nbsp;

	<div id="pb_add_icon_div" style="display:none">
		<?php
		$s = list_files( PBX_DIR.'assets/images/icons' );

		$j = 0;
		$allowed_img = array('jpeg','gif','jpg','png');
		$new_arr = array();
		foreach( $s as $a ) {
			$f = basename( $a );
			$t = explode(".", $f);
			$tt = array_pop( $t );
			$t = implode( ".", $t );
			if( in_array( $tt, $allowed_img ) ) {
				$new_arr[basename( $a )] = array( $t, $f );
			}
		}

		ksort($new_arr);
		$j = 0;
		echo "Choose Icon<hr/>";
		foreach ( $new_arr as $i => $v ) {
			echo '<a href="javascript:;" title="'.esc_attr($v[0]).'"><img alt="" src="'.PBX_URL.'assets/images/icons/'.esc_attr($v[1]).'"></a>'."\n";
			$j++;
			if( $j % 7 == 0 ) {
				echo "<br/>";
			}
		}
		?>
	</div>
	</div>
<?php
$html = ob_get_contents();
ob_end_clean();
