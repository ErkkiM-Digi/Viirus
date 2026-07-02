jQuery(document).ready(function($) {
	var scanFindings = [];

	$('#wp-antivirus-start-scan').on('click', function(e) {
		e.preventDefault();

		$(this).prop('disabled', true);
		$('#wp-antivirus-status-text').show().text('Scanning core files...');
		$('#wp-antivirus-progress-container').show();
		$('#wp-antivirus-progress-bar-inner').css('width', '10%');
		$('#wp-antivirus-results-container').hide();
		$('#wp-antivirus-results-table tbody').empty();
		scanFindings = [];

		runScanStep('core', 0);
	});

	function runScanStep(step, offset) {
		$.ajax({
			url: wpAntivirusData.ajaxUrl,
			type: 'POST',
			data: {
				action: 'wp_antivirus_scan',
				nonce: wpAntivirusData.nonce,
				step: step,
				offset: offset
			},
			success: function(response) {
				if (response.success) {
					var data = response.data;

					// Store findings
					if (data.findings && data.findings.length > 0) {
						scanFindings = scanFindings.concat(data.findings);
					}

					if (data.is_done) {
						finishScan();
					} else {
						updateScanStatus(data.next_step);
						runScanStep(data.next_step, data.next_offset);
					}
				} else {
					$('#wp-antivirus-status-text').text('Scan error: ' + response.data);
					$('#wp-antivirus-start-scan').prop('disabled', false);
				}
			},
			error: function() {
				$('#wp-antivirus-status-text').text('Scan failed due to a server error.');
				$('#wp-antivirus-start-scan').prop('disabled', false);
			}
		});
	}

	function updateScanStatus(step) {
		var text = '';
		var percent = '0%';
		switch(step) {
			case 'core': text = 'Scanning core files...'; percent = '25%'; break;
			case 'plugins_themes': text = 'Scanning plugins and themes...'; percent = '50%'; break;
			case 'database': text = 'Scanning database...'; percent = '75%'; break;
		}
		$('#wp-antivirus-status-text').text(text);
		$('#wp-antivirus-progress-bar-inner').css('width', percent);
	}

	function finishScan() {
		$('#wp-antivirus-progress-bar-inner').css('width', '100%');
		$('#wp-antivirus-status-text').text('Scan complete!');
		$('#wp-antivirus-start-scan').prop('disabled', false).text('Run Scan Again');

		renderResults();
	}

	function renderResults() {
		var tbody = $('#wp-antivirus-results-table tbody');
		tbody.empty();

		if (scanFindings.length === 0) {
			$('#wp-antivirus-results-summary').html('<strong>Great news!</strong> No threats were found on your website.');
			$('#wp-antivirus-results-container').show();
			$('#wp-antivirus-clean-selected').hide();
			$('#wp-antivirus-google-notice').hide();
			return;
		}

		$('#wp-antivirus-results-summary').html('<strong>Warning!</strong> We found ' + scanFindings.length + ' potential threat(s).');
		$('#wp-antivirus-clean-selected').show();

		$.each(scanFindings, function(index, item) {
			var row = $('<tr class="wp-antivirus-threat-row"></tr>');
			var checkbox = $('<input type="checkbox" class="wp-antivirus-item-cb">').data('item', item);

			row.append($('<th scope="row" class="check-column"></th>').append(checkbox));
			row.append($('<td></td>').text(item.threat));
			row.append($('<td></td>').text(item.file));

			var cleanBtn = $('<button class="button button-small wp-antivirus-clean-single">Clean</button>').data('item', item);
			row.append($('<td></td>').append(cleanBtn));

			tbody.append(row);
		});

		$('#wp-antivirus-results-container').show();
		$('#wp-antivirus-google-notice').show(); // Show google notice since threats were found
	}

	// Clean single item
	$(document).on('click', '.wp-antivirus-clean-single', function(e) {
		e.preventDefault();
		var btn = $(this);
		var item = btn.data('item');

		btn.prop('disabled', true).text('Cleaning...');
		cleanItem(item, btn.closest('tr'));
	});

	// Check all
	$('#wp-antivirus-check-all').on('click', function() {
		$('.wp-antivirus-item-cb').prop('checked', $(this).prop('checked'));
	});

	// Clean selected
	$('#wp-antivirus-clean-selected').on('click', function(e) {
		e.preventDefault();
		var selected = $('.wp-antivirus-item-cb:checked');
		if (selected.length === 0) {
			alert('Please select items to clean.');
			return;
		}

		$(this).prop('disabled', true).text('Cleaning Selected...');

		var promises = [];
		selected.each(function() {
			var cb = $(this);
			var item = cb.data('item');
			var tr = cb.closest('tr');
			tr.find('.wp-antivirus-clean-single').prop('disabled', true).text('Cleaning...');

			promises.push(cleanItemAjax(item).then(function(res) {
				if(res.success) {
					tr.remove();
				} else {
					tr.find('.wp-antivirus-clean-single').text('Failed');
				}
			}));
		});

		$.when.apply($, promises).always(function() {
			$('#wp-antivirus-clean-selected').prop('disabled', false).text('Clean Selected');
			if ($('.wp-antivirus-item-cb').length === 0) {
				$('#wp-antivirus-results-summary').html('All selected threats have been cleaned.');
				$('#wp-antivirus-clean-selected').hide();
			}
		});
	});

	function cleanItemAjax(item) {
		return $.ajax({
			url: wpAntivirusData.ajaxUrl,
			type: 'POST',
			data: {
				action: 'wp_antivirus_clean',
				nonce: wpAntivirusData.nonce,
				item: JSON.stringify(item)
			}
		});
	}

	function cleanItem(item, trElement) {
		cleanItemAjax(item).done(function(response) {
			if (response.success) {
				trElement.fadeOut(function() { $(this).remove(); });
			} else {
				alert('Error: ' + response.data);
				trElement.find('.wp-antivirus-clean-single').text('Failed').prop('disabled', false);
			}
		}).fail(function() {
			alert('Server error occurred while cleaning.');
			trElement.find('.wp-antivirus-clean-single').text('Failed').prop('disabled', false);
		});
	}
});
