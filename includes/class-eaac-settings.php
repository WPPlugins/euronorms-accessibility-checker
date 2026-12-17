<?php
/**
 * Plugin settings manager.
 *
 * @package EAA_Accessibility_Checker
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages plugin options and API key encryption.
 */
class EAAC_Settings {

	/**
	 * Option key for the settings array.
	 *
	 * @var string
	 */
	private const OPTION_KEY = 'eaac_settings';

	/**
	 * Option key for the encrypted API key.
	 *
	 * @var string
	 */
	private const API_KEY_OPTION = 'eaac_api_key_encrypted';

	/**
	 * Encryption cipher.
	 *
	 * @var string
	 */
	private const CIPHER = 'aes-256-cbc';

	/**
	 * Get a plugin option value.
	 *
	 * @param string $key     Option key.
	 * @param mixed  $default Default value if not set.
	 * @return mixed
	 */
	public function get_option( string $key, mixed $default = '' ): mixed {
		$options = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $options ) ) {
			return $default;
		}

		return $options[ $key ] ?? $default;
	}

	/**
	 * Get all plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_all_options(): array {
		$options = get_option( self::OPTION_KEY, array() );
		return is_array( $options ) ? $options : array();
	}

	/**
	 * Save plugin settings.
	 *
	 * Sanitizes all input before persisting.
	 *
	 * @param array<string, mixed> $data Raw form data.
	 * @return bool True on success.
	 */
	public function save_settings( array $data ): bool {
		$sanitized = array(
			'site_url'           => isset( $data['site_url'] ) ? esc_url_raw( $data['site_url'] ) : get_site_url(),
			'notification_email' => isset( $data['notification_email'] ) ? sanitize_email( $data['notification_email'] ) : get_option( 'admin_email' ),
			'scan_frequency'     => isset( $data['scan_frequency'] ) ? sanitize_text_field( $data['scan_frequency'] ) : 'manual',
		);

		// Validate scan frequency.
		$allowed_frequencies = array( 'manual', 'weekly', 'monthly' );
		if ( ! in_array( $sanitized['scan_frequency'], $allowed_frequencies, true ) ) {
			$sanitized['scan_frequency'] = 'manual';
		}

		return update_option( self::OPTION_KEY, $sanitized );
	}

	/**
	 * Get the decrypted API key.
	 *
	 * @return string API key or empty string if not set.
	 */
	public function get_api_key(): string {
		$encrypted = get_option( self::API_KEY_OPTION, '' );

		if ( empty( $encrypted ) ) {
			return '';
		}

		$decoded = base64_decode( $encrypted, true );
		if ( false === $decoded ) {
			return '';
		}

		$iv_length = openssl_cipher_iv_length( self::CIPHER );
		if ( false === $iv_length || strlen( $decoded ) < $iv_length ) {
			return '';
		}

		$iv            = substr( $decoded, 0, $iv_length );
		$cipher_text   = substr( $decoded, $iv_length );
		$encryption_key = $this->get_encryption_key();

		$decrypted = openssl_decrypt( $cipher_text, self::CIPHER, $encryption_key, OPENSSL_RAW_DATA, $iv );

		return false !== $decrypted ? $decrypted : '';
	}

	/**
	 * Encrypt and store the API key.
	 *
	 * @param string $key Raw API key.
	 * @return bool True on success.
	 */
	public function set_api_key( string $key ): bool {
		if ( empty( $key ) ) {
			return delete_option( self::API_KEY_OPTION );
		}

		$iv_length      = openssl_cipher_iv_length( self::CIPHER );
		$iv             = openssl_random_pseudo_bytes( $iv_length );
		$encryption_key = $this->get_encryption_key();

		$encrypted = openssl_encrypt( $key, self::CIPHER, $encryption_key, OPENSSL_RAW_DATA, $iv );

		if ( false === $encrypted ) {
			return false;
		}

		$stored = base64_encode( $iv . $encrypted );

		return update_option( self::API_KEY_OPTION, $stored );
	}

	/**
	 * Check whether an API key is configured.
	 *
	 * @return bool
	 */
	public function has_api_key(): bool {
		return '' !== $this->get_api_key();
	}

	/**
	 * Get the API base URL.
	 *
	 * @return string
	 */
	public function get_api_base_url(): string {
		/**
		 * Filter the API base URL.
		 *
		 * @param string $url Default API base URL.
		 */
		return apply_filters( 'eaac_api_base_url', 'https://euronorms.eu/api' );
	}

	/**
	 * Derive the encryption key from AUTH_KEY.
	 *
	 * @return string 32-byte key.
	 */
	private function get_encryption_key(): string {
		$base = defined( 'AUTH_KEY' ) && AUTH_KEY ? AUTH_KEY : 'eaac-default-key-change-me';
		return hash( 'sha256', $base, true );
	}
}
