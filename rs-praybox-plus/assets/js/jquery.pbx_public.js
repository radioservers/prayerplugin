if ( typeof jQuery == "function" ) {
jQuery(document).ready(function($){
	$('body').on( 'click', '.prayed_for', function(event){
		event.preventDefault();
		$this = $(this);
		var data = {
			action: 'pb_pray_action',
			call: 'pray',
			pb_request_id: $(this).data('id'),
			_ajax_nonce	: pbx_ajax_object.ajax_nonce
		};

		$this.siblings('.spinner').addClass('is-active');
		if ( $this.closest('tr.pb-requestrow').length > 0 ) {
			$this.closest('tr').find('.prayed_for').prop( 'disabled', 'disabled' );
			$this.closest('tr').find('.flag_this_request').prop( 'disabled', 'disabled' );
		} else {
			$this.closest('table').find('.prayed_for').prop( 'disabled', 'disabled' );
			$this.closest('table').find('.flag_this_request').prop( 'disabled', 'disabled' );
		}

		var myajax = jQuery.post( pbx_ajax_object.ajaxurl, data, function(response) {
			$this.siblings('.spinner').removeClass('is-active');
			if ( $this.closest('tr.pb-requestrow').length > 0 ) {
				$this.closest('tr').find('.prayed_for').prop( 'disabled', false );
				$this.closest('tr').find('.flag_this_request').prop( 'disabled', false );
			} else {
				$this.closest('table').find('.prayed_for').prop( 'disabled', false );
				$this.closest('table').find('.flag_this_request').prop( 'disabled', false );
			}
			if( response != '-1' && ! response.err ) {
				alert(response.msg);
				if ( response.prayed_num ) {
					$('.prayed-num-' + $this.data('id') ).html( response.prayed_num );
				}
			} else {
				alert('Error '+response.err+': '+ response.msg );
			}
		}, "json");
		$(window).unload( function() { myajax.abort(); } );
	});

	$('body').on( 'click', '.flag_this_request', function(event){
		event.preventDefault();
		$this = $(this);
		var data = {
			action: 'pb_pray_action',
			call: 'flag',
			pb_request_id: $(this).data('id'),
			_ajax_nonce	: pbx_ajax_object.ajax_nonce
		};

		$this.siblings('.spinner').addClass('is-active');
		if ( $this.closest('tr.pb-requestrow').length > 0 ) {
			$this.closest('tr').find('.prayed_for').prop( 'disabled', 'disabled' );
			$this.closest('tr').find('.flag_this_request').prop( 'disabled', 'disabled' );
		} else {
			$this.closest('table').find('.prayed_for').prop( 'disabled', 'disabled' );
			$this.closest('table').find('.flag_this_request').prop( 'disabled', 'disabled' );
		}
		var myajax = jQuery.post( pbx_ajax_object.ajaxurl, data, function(response) {
			$this.siblings('.spinner').removeClass('is-active');
			if ( $this.closest('tr.pb-requestrow').length > 0 ) {
				$this.closest('tr').find('.prayed_for').prop( 'disabled', false );
				$this.closest('tr').find('.flag_this_request').prop( 'disabled', false );
			} else {
				$this.closest('table').find('.prayed_for').prop( 'disabled', false );
				$this.closest('table').find('.flag_this_request').prop( 'disabled', false );
			}
			if( response != '-1' && ! response.err ) {
				alert(response.msg);
			} else {
				alert('Error '+response.err+': '+ response.msg );
			}
		}, "json");
		$(window).unload( function() { myajax.abort(); } );
	});

	$('body').on( 'click', '.wppb-details-map', function(event){
		event.preventDefault();
		$this = $(this);

		if ( $this.closest('tr').next().hasClass('wppb_details_tr') ) {
			$('.wppb_details_tr').slideUp();
			if ( $this.closest('tr').next().is(':hidden') ) {
				$this.closest('tr').next().slideDown();
			} else {
				$this.closest('tr').next().slideUp();
			}
			return false;
		}
		var data = {
			action: 'pb_pray_details',
			call: 'pb_pray_details',
			pb_request_id: $(this).data('id'),
			_ajax_nonce	: pbx_ajax_object.ajax_nonce
		};

		$this.siblings('.spinner').addClass('is-active');
		var myajax = jQuery.post( pbx_ajax_object.ajaxurl, data, function(response) {
			$this.siblings('.spinner').removeClass('is-active');
			if( response != '-1' && ! response.err ) {
				$this.closest('tr').after( response.html );
				$('.wppb_details_tr').slideUp();
				if ( $this.closest('tr').next().hasClass('wppb_details_tr') ) {
					$this.closest('tr').next().slideDown();
				}
				console.log(response.msg);
			} else {
				alert('Error '+response.err+': '+ response.msg );
			}
		}, "json");
		$(window).unload( function() { myajax.abort(); } );
	});
});
}