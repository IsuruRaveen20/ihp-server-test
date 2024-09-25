var jq = jQuery.noConflict();
jq(document).ready(function() {
	// Add icon dynamically after each input field
	jq('.js-form-item-keys .uk-form-controls').each(function() {
		var icon = jq('<img>', {
			src: '/sites/default/files/inline-images/search_icon.png', // Path to your PNG icon
			class: 'search-icon'
		});
		jq(this).append(icon);
	});

	// Event listener for the icon click
	jq(document).on('click', '.search-icon', function() {
		var $form = jq(this).closest('form');
		$form.submit();
	});

	// Below is for toggling dropdowns
	//Dropdown Toggle START

	jq('.uk-accordion a.uk-accordion-title').on('click', function() {
		if (jq(this).hasClass('clicked')) {
			jq(this).removeClass('clicked');
		} else {
			var $similarButtons = jq('.uk-accordion a.uk-accordion-title').not(this);

			$similarButtons.each(function() {

				var $otherChild = jq(this).closest('li');
				if ($otherChild.hasClass('uk-open')) {
					jq(this).addClass('clicked');
					var event = new MouseEvent('click', {
						view: window,
						bubbles: true,
						cancelable: true
					});
					this.dispatchEvent(event);
					//console.log("Hello");
				}

			});
		}
	});
	// Dropdown Toggle END

});