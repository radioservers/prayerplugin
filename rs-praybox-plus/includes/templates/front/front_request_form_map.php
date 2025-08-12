<?php
defined( 'ABSPATH' ) || die( 'Silence ' );
?>

<style type="text/css">
/* maps */
#map2 { height: 350px; width:600px; border:1px solid #ddd;}
#map { position:relative; padding-bottom:75%; height: 0; overflow:hidden; border:1px solid #ddd; width:100%;}
.wp-admin #map{ max-width:600px; min-height:400px; padding-bottom:unset; }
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
</style>

<script type="text/javascript">
	var geocoder;
	var map;
	var title = ( !! document.getElementById("map-title") ? document.getElementById("map-title").value : '' );
	var address = ( !! document.getElementById("map-address") ? document.getElementById("map-address").value : '' );
	var zoom = 17;
	var marker;
	var loaded = false;

	function updateInput(zoomlatLng) {
		document.getElementById("my_location_zoomlatLng").value = zoomlatLng;
	}
	function setvalues(zoom, latLng)
	{
		map.setCenter(latLng);
		map.setZoom(zoom);

		var marker = new google.maps.Marker({
			map: map,
			position: latLng,
			draggable: true,
			title: address
		});

		var infoWindow = new google.maps.InfoWindow({
			content: '<strong>'+title+'</strong><br/>'+address
		});
		marker.addListener('click', function() {
			infoWindow.open(map, marker);
		});
		updateInput(zoom +';;'+latLng);
		google.maps.event.addListener(marker, 'dragend', function(event) {
			zoom	= map.getZoom(); 
			latLng= event.latLng;
			updateInput(zoom+';;'+latLng);
		});
		map.addListener('zoom_changed', function() {
			zoom	= map.getZoom(); 
			updateInput(zoom+';;'+latLng);
		});
	}

	function codeAddress() {
		var title = document.getElementById("map-title").value;
		var address = document.getElementById("map-address").value;
		var address_arr = [];
		var has_address = false;
		if ( address == '' && !!document.getElementById("pbx_address") ) {
			if ( document.getElementById("pbx_address").value != '' ) {
				address_arr.push( document.getElementById("pbx_address").value );
				has_address = true;
			}
			if ( document.getElementById("pbx_city").value != '' ) { 
				address_arr.push( document.getElementById("pbx_city").value );
				has_address = true;
			}
			if ( document.getElementById("pbx_zip").value != '' ) {
				address_arr.push( document.getElementById("pbx_zip").value ); 
				has_address = true;
			}
			if ( document.getElementById("pbx_state").value != '' ) {
				address_arr.push( document.getElementById("pbx_state").value + ', ' + document.getElementById("pbx_country").value );
				has_address = true;
			}
			if ( has_address == true ) {
				address = address_arr.join(', ');
				/* document.getElementById("map-address").value = address; */
			}
		}

		if ( loaded !== false && address == '' && !!document.getElementById("pbx_address") ) {
			alert('Please enter a valid and complete address');
			return false;
		}
		if ( address != '' ) {
			geocoder = new google.maps.Geocoder();
			geocoder.geocode( { 'address': address }, function(results, status) {
				if (status == google.maps.GeocoderStatus.OK) {
					zoom = 17;
					latLng = results[0].geometry.location;
					setvalues(zoom, latLng);
				} else {
					alert("Geocode was not successful for the following reason: " + status);
				}
			});
		}
		loaded = true;
	}
	function setAddress()
	{
		my_location = document.getElementById("my_location_zoomlatLng").value.split(';;');
		zoom	= parseInt( my_location[0], 10 );
		my_location = my_location[1].replace("(", "").replace(")", "").split(","); 
		latLng = new google.maps.LatLng(my_location[0], my_location[1]);
		setvalues(zoom, latLng);
	}
	function initialize() {
		var latlng = new google.maps.LatLng(39, -100);
		var mapOptions = {
			zoom: 4,
			center: latlng
		}
		map = new google.maps.Map(document.getElementById("map"), mapOptions);
		if( document.getElementById("my_location_zoomlatLng").value == '' ) {
			codeAddress();
		} else {
			setAddress();
		}
		google.maps.event.addDomListener(window, "resize", function() {
			var center = map.getCenter();
			google.maps.event.trigger(map, "resize");
			map.setCenter(center); 
		});
	}
	function reset_initialize() {
		document.getElementById("my_location_zoomlatLng").value = '';
		initialize();
	}
</script>

<script type="text/javascript" src="https://maps.googleapis.com/maps/api/js?key=<?php echo esc_attr( pb_get_option( 'pb_google_maps' ) );?>&callback=initialize" async defer></script>