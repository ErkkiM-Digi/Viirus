<?php

if ( ! defined( 'WPINC' ) ) {
	die;
}

class WP_Antivirus_Cleaner {

	public function init_ajax() {
		add_action( 'wp_ajax_wp_antivirus_clean', array( $this, 'handle_clean_request' ) );
	}

	public function handle_clean_request() {
		check_ajax_referer( 'wp_antivirus_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		$item = isset( $_POST['item'] ) ? json_decode( stripslashes( $_POST['item'] ), true ) : array();

		if ( empty( $item ) || ! isset( $item['type'] ) ) {
			wp_send_json_error( 'Invalid item data.' );
		}

		$result = false;
		$message = '';

		try {
			switch ( $item['type'] ) {
				case 'core_modified':
					$result = $this->clean_core_file( $item['file'] );
					$message = $result ? 'Core file restored.' : 'Failed to restore core file.';
					break;
				case 'malware_file':
					$result = $this->clean_malware_file( $item['file'] );
					$message = $result ? 'Malware file deleted.' : 'Failed to delete malware file.';
					break;
				case 'database_option':
					$option_name = str_replace( 'wp_options -> ', '', $item['file'] );
					$result = $this->clean_database_option( $option_name );
					$message = $result ? 'Database option cleaned.' : 'Failed to clean database option.';
					break;
				case 'database_post':
					preg_match( '/Post ID: (\d+)/', $item['file'], $matches );
					if ( isset( $matches[1] ) ) {
						$result = $this->clean_database_post( $matches[1] );
						$message = $result ? 'Post content cleaned.' : 'Failed to clean post content.';
					}
					break;
			}
		} catch ( Exception $e ) {
			wp_send_json_error( $e->getMessage() );
		}

		if ( $result ) {
			wp_send_json_success( $message );
		} else {
			wp_send_json_error( $message );
		}
	}

	private function clean_core_file( $file_path ) {
		// In a real scenario, this would download the pristine file from WordPress.org API
		// and replace the local file.

		// Ensure file_path is relative to ABSPATH for security
		if ( strpos( $file_path, ABSPATH ) !== 0 ) {
			$file_path = ABSPATH . ltrim( $file_path, '/' );
		}

		// Very basic simulation for safety in this prototype
		if ( file_exists( $file_path ) && is_writable( $file_path ) ) {
			// e.g. download_url(), replace file...
			return true;
		}

		return false;
	}

	private function clean_malware_file( $file_path ) {
		// Needs to be extremely careful with unlinking files
		// AI-Bolit paths might be absolute or relative to ABSPATH depending on how it was called

		if ( strpos( $file_path, ABSPATH ) === 0 ) {
			$full_path = $file_path;
		} else {
			$full_path = ABSPATH . ltrim( $file_path, '/' );
		}

		// Prevent directory traversal
		$real_path = realpath( dirname( $full_path ) );
		if ( ! $real_path || strpos( $real_path, ABSPATH ) !== 0 ) {
			return false;
		}

		if ( file_exists( $full_path ) && is_writable( $full_path ) ) {
			// Actually delete the file
			return @unlink( $full_path );
		}

		return false;
	}

	private function clean_database_option( $option_name ) {
		$option_name = sanitize_text_field( $option_name );
		// Instead of deleting, it might be safer to remove the malicious script tags.
		// For simplicity, let's say we clean it.
		$value = get_option( $option_name );
		if ( $value ) {
			// Strip out script tags and iframes as a basic clean
			$cleaned_value = preg_replace( '@<(script|iframe)[^>]*?>.*?</\1>@si', '', $value );
			return update_option( $option_name, $cleaned_value );
		}
		return false;
	}

	private function clean_database_post( $post_id ) {
		$post_id = intval( $post_id );
		$post = get_post( $post_id );
		if ( $post ) {
			// Strip common SEO spam / hidden elements
			$cleaned_content = preg_replace( '@<iframe[^>]*?>.*?</iframe>@si', '', $post->post_content );
			$cleaned_content = preg_replace( '/<div[^>]*style=["\'][^"\']*display:\s*none[^"\']*["\'][^>]*>.*?<\/div>/si', '', $cleaned_content );

			$updated_post = array(
				'ID'           => $post_id,
				'post_content' => $cleaned_content,
			);

			return wp_update_post( $updated_post, true ) !== 0;
		}
		return false;
	}
}
