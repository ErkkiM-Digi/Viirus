<div class="wrap wp-antivirus-wrap">
	<h1>WP Antivirus Scanner</h1>

	<div class="wp-antivirus-panel">
		<p>Scan your site for malware, backdoors, SEO spam, and other threats.</p>

		<div class="wp-antivirus-controls">
			<button id="wp-antivirus-start-scan" class="button button-primary button-large">Start Full Scan</button>
			<span id="wp-antivirus-status-text" style="display:none; margin-left:10px;">Initializing scan...</span>
		</div>

		<div id="wp-antivirus-progress-container" style="display:none; margin-top:20px;">
			<div id="wp-antivirus-progress-bar">
				<div id="wp-antivirus-progress-bar-inner"></div>
			</div>
		</div>
	</div>

	<div id="wp-antivirus-results-container" style="display:none; margin-top:20px;">
		<h2>Scan Results</h2>
		<p id="wp-antivirus-results-summary"></p>

		<table class="wp-list-table widefat fixed striped" id="wp-antivirus-results-table">
			<thead>
				<tr>
					<th scope="col" class="manage-column check-column"><input type="checkbox" id="wp-antivirus-check-all"></th>
					<th scope="col" class="manage-column">Threat / Finding</th>
					<th scope="col" class="manage-column">Location</th>
					<th scope="col" class="manage-column">Action</th>
				</tr>
			</thead>
			<tbody>
				<!-- Results will be injected here via JS -->
			</tbody>
		</table>

		<div class="wp-antivirus-actions" style="margin-top:15px;">
			<button id="wp-antivirus-clean-selected" class="button button-primary">Clean Selected</button>
		</div>
	</div>

	<div id="wp-antivirus-google-notice" class="notice notice-success" style="display:none; margin-top:20px;">
		<h3>Is your site clean now? Remove the Google Warning!</h3>
		<p>If Google has flagged your site as "Dangerous", you need to request a review via Google Search Console once you have cleaned the malware.</p>
		<ol>
			<li>Go to <a href="https://search.google.com/search-console/about" target="_blank">Google Search Console</a>.</li>
			<li>Select your website property.</li>
			<li>Go to <strong>Security & Manual Actions</strong> -> <strong>Security issues</strong>.</li>
			<li>Click <strong>Request Review</strong> and explain that you have removed the malicious code using WP Antivirus Scanner.</li>
		</ol>
	</div>
</div>
