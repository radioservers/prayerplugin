if( typeof jQuery == "function" ) {
jQuery(document).ready(function($){

// PrayBox Interface Show/Hide
	$('input.praybox-all-checkboxes').on('click',function(){
		if($(this).is(':checked')){
			$('input.praybox-id-checkbox').attr('checked',true);
		}else{
			$('input.praybox-id-checkbox').attr('checked',false);
		}
	});

	function showhidetabs( $this ) {
		var fields_div_id = $this.attr('rel');
		if($this.text()=="show"){
			$this.text("hide");
			$('#'+fields_div_id).removeClass('hidden').addClass('visible');
		}else{
			$this.text("show");
			$('#'+fields_div_id).removeClass('visible').addClass('hidden');
		}
	}
	$('#pbx-wrap h3').on('click',function(event){
		event.preventDefault();
		event.stopPropagation();
		showhidetabs( $(this).find('span.showhide-fields') );
	});

	$('#pbx-wrap h3 span.showhide-fields').on('click',function(event){
		event.preventDefault();
		event.stopPropagation();
		showhidetabs( $(this) );
	});


// PrayBox AJAX
	$(document).ready(function($) {
	
		$('a.praybox-remove-checked').on('click',function(){
			var req_list = $.map($('input.praybox-id-checkbox:checked'), function(n,i){
				return n.value;
			}).join(',');

			$(this).siblings('.spinner').addClass('is-active');
			var data = {
				action: 'pb_remove_reqs',
				req_list: req_list
			};
		
			$.post(ajaxurl, data, function(response) {
				alert(response + " requests deleted.");
				$(this).siblings('.spinner').removeClass('is-active');
				location.reload();
			});
		});
	});
});
};