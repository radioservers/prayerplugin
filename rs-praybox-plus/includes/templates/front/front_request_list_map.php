<?php
defined( 'ABSPATH' ) or die( 'Silence' );
?>
<style type="text/css">
/* maps */
#map { position:relative; padding-bottom:75%; height: 0; overflow:hidden; border:1px solid #ddd;}
#map iframe{position;abslute; top:0; left:0; width:100%!important; height:100%!important;}
#target { width: 345px; }
.controls { margin-top: 10px; border: 1px solid transparent; border-radius: 2px 0 0 2px; box-sizing: border-box; -moz-box-sizing: border-box; height: 32px; 
		outline: none; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);}
#pac-input { background-color: #fff; font-family: Roboto; font-size: 15px; font-weight: 300; margin-left: 12px; padding: 0 11px 0 13px; 
		text-overflow: ellipsis; width: 300px;}
#pac-input:focus { border-color: #4d90fe;}
.pac-container { font-family: Roboto;}
#type-selector { color: #fff; background-color: #4d90fe; padding: 5px 11px 0px 11px;}
#type-selector label { font-family: Roboto; font-size: 13px; font-weight: 300;}
.gm-style .gm-style-iw strong{font-weight:bold;}

.wppb-category-switch{margin:10px 0; padding:10px 0; width:100%; line-height:2.7!important;}
.wppb-category-switch a{margin:0 5px!important; padding:6px 12px!important; border:1px solid #aeaeae; border-radius: 5px; box-shadow: 0 1px 2px 0 #aeaeae; text-decoration:none!important;;}
.wppb-category-switch a:hover{box-shadow: 0 1px 4px 0 #aeaeae; background-color:#f3f3f3; }
.wppb-category-switch a img{margin:0 10px 0 0!important; padding:0!important; width:15px; height:15px; box-shadow:none!important;}
</style>

<div id="map"></div><br/>
<script type="text/javascript">
	var map;
	var zoom = 17;
	var markers = [];
	var wppb_places = [];

	function toggle_cats( cat_id ) {
		if( wppb_places.length > 0 ){
			kk = 0;
			wppb_places.forEach(function(place) {
				markers[kk].setVisible(true);
				if ( 'all' != cat_id && place[5] != cat_id ) {
					markers[kk].setVisible(false);
				}
				kk++;
			});
		}
	}

	function setmarkers( show ) {
		wppb_places = [
			<?php echo implode( ",\n", $map_location ) ."\n";?>
		];
		var bounds = new google.maps.LatLngBounds();
		infowindow = new google.maps.InfoWindow({
			content: '',
			minWidth: 250
		});

		ii = 0;
		if( wppb_places.length > 0 ){
			wppb_places.forEach(function(place){
				ii++;
				var icon = {
					url: place[2],
					size: new google.maps.Size(71, 71),
					origin: new google.maps.Point(0, 0),
					anchor: new google.maps.Point(17, 34),
					scaledSize: new google.maps.Size(25, 25)
				};
				ll = new google.maps.LatLng(place[0], place[1]);
				marker = new google.maps.Marker({
					map: map,
					title: place[3],
					icon: icon,
					clickable: true,
					position: ll
				});
				bounds.extend( ll );

				google.maps.event.addListener(marker, 'click', function() {
					infowindow.close();
					try{ if( infowindowtime != null ) clearTimeout( infowindowtime ); } catch(e){}
					infowindow.setContent('<div style="min-width:200px;max-width:350;"><strong>'+place[3]+'</strong><br/>'+place[4]+'</div>');
					infowindow.open(map, this);
					infowindowtime = setTimeout(function () { infowindow.close(); }, 20000);
				});
				markers.push( marker );
			});

			map.setCenter(bounds.getCenter());
			map.fitBounds(bounds);
			setTimeout( function() { if( map.getZoom() > 17 ) { map.setZoom( 17 );}}, 4000 );
			setTimeout( function() { if( map.getZoom() > 17 ) { map.setZoom( 17 );}}, 9000 );

			var resize1 = false;
			google.maps.event.addDomListener(window, "resize", function() {
				if( ! resize1 ){
				resize1 = setTimeout( function(){
				google.maps.event.trigger(map, "resize");
				map.setCenter(bounds.getCenter());
				map.fitBounds(bounds);
				resize1 = false;
				}, 100 );
				}
			});

		}//wppb_places.length
	}
	function initialize() {
		var latlng = new google.maps.LatLng(39, -100);
		var mapOptions = {
			zoom: 4,
			center: latlng,
			mapTypeId: google.maps.MapTypeId.ROADMAP,
			panControl: true,
			zoomControl: true,
			scaleControl: true
		}
		map = new google.maps.Map(document.getElementById("map"), mapOptions);

		<?php 
			$map_content = file_get_contents( PBX_DIR . 'assets/css/map.json' );

			if ( ! empty( $map_content ) ) { 
		?>
		const styledMapType = new google.maps.StyledMapType( <?php echo wp_kses_post( $map_content ); ?> );
		map.mapTypes.set("styled_map", styledMapType);
		map.setMapTypeId("styled_map");
		<?php
			}
		?>
		setmarkers();
	}
	function show_ginfo( id ) {
		google.maps.event.trigger(markers[id], 'click');
		location.href = "#wppb_container";
	}
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo esc_attr( pb_get_option( 'pb_google_maps' ) );?>&callback=initialize" async defer></script>
<style>.entry-content #map img{box-shadow: initial!important;}</style>
