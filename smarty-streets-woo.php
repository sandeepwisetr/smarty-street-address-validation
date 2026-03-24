<?php
/**
 * Plugin Name: Smarty Streets Address Validation for WooCommerce
 * Description: Integrates Smarty Streets Address Validation API with WooCommerce checkout
 * Version: 1.0.1
 * Author: Funnelkit
 * Text Domain: smarty-streets-woo
 * Domain Path: /languages
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class
 */
class Smarty_Streets_WooCommerce {

	/**
	 * Smarty API credentials
	 */
	private $auth_id;
	private $auth_token;

	/**
	 * Option name in the database
	 */
	private $option_name = 'smarty_streets_woo_options';

	/**
	 * Constructor
	 */
	public function __construct() {
		// Get API credentials from options
		$options          = get_option( $this->option_name, array() );
		$this->auth_id    = isset( $options['auth_id'] ) ? $options['auth_id'] : '';
		$this->auth_token = isset( $options['auth_token'] ) ? $options['auth_token'] : '';
//'232369277925755816';
		// Initialize the plugin
		add_action( 'init', array( $this, 'init' ) );

		// Add admin menu
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );

		// Register settings
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'before_woocommerce_init', [ $this, 'hpos_compatibility_declaration' ] );
	}

	/**
	 * Initialize the plugin
	 */
	public function init() {
		// Only load frontend functionality on the front end
		if ( ! is_admin() && class_exists( 'WooCommerce' ) ) {
			// Enqueue scripts and styles
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		}

		// Add the AJAX handler for address validation (available for both admin and frontend)
		add_action( 'wp_ajax_validate_address', array( $this, 'ajax_validate_address' ) );
		add_action( 'wp_ajax_nopriv_validate_address', array( $this, 'ajax_validate_address' ) );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_submenu_page( 'woocommerce', __( 'Smarty Streets Settings', 'smarty-streets-woo' ), __( 'Smarty Streets', 'smarty-streets-woo' ), 'manage_options', 'smarty-streets-woo', array(
			$this,
			'display_settings_page'
		) );
	}

	/**
	 * Register settings
	 */
	public function register_settings() {
		register_setting( 'smarty_streets_woo_settings', $this->option_name, array( $this, 'sanitize_settings' ) );

		add_settings_section( 'smarty_streets_woo_section', __( 'API Credentials', 'smarty-streets-woo' ), array( $this, 'settings_section_callback' ), 'smarty-streets-woo' );

		add_settings_field( 'auth_id', __( 'Auth ID', 'smarty-streets-woo' ), array( $this, 'auth_id_field_callback' ), 'smarty-streets-woo', 'smarty_streets_woo_section' );

		add_settings_field( 'auth_token', __( 'Auth Token', 'smarty-streets-woo' ), array( $this, 'auth_token_field_callback' ), 'smarty-streets-woo', 'smarty_streets_woo_section' );
	}

	/**
	 * Sanitize settings
	 */
	public function sanitize_settings( $input ) {
		$sanitized_input = array();

		if ( isset( $input['auth_id'] ) ) {
			$sanitized_input['auth_id'] = sanitize_text_field( $input['auth_id'] );
		}

		if ( isset( $input['auth_token'] ) ) {
			$sanitized_input['auth_token'] = sanitize_text_field( $input['auth_token'] );
		}

		return $sanitized_input;
	}

	/**
	 * Settings section callback
	 */
	public function settings_section_callback() {
		echo '<p>' . __( 'Enter your Smarty Streets API credentials below. You can obtain these from your Smarty Streets account dashboard.', 'smarty-streets-woo' ) . '</p>';
	}

	/**
	 * Auth ID field callback
	 */
	public function auth_id_field_callback() {
		$options = get_option( $this->option_name );
		$auth_id = isset( $options['auth_id'] ) ? $options['auth_id'] : '';

		echo '<input type="text" id="auth_id" name="' . $this->option_name . '[auth_id]" value="' . esc_attr( $auth_id ) . '" class="regular-text">';
	}

	/**
	 * Auth Token field callback
	 */
	public function auth_token_field_callback() {
		$options    = get_option( $this->option_name );
		$auth_token = isset( $options['auth_token'] ) ? $options['auth_token'] : '';

		echo '<input type="text" id="auth_token" name="' . $this->option_name . '[auth_token]" value="' . esc_attr( $auth_token ) . '" class="regular-text">';
	}

	/**
	 * Display settings page
	 */
	public function display_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Check if settings were updated
		if ( isset( $_GET['settings-updated'] ) ) {
			add_settings_error( 'smarty_streets_woo_messages', 'smarty_streets_woo_message', __( 'Settings Saved', 'smarty-streets-woo' ), 'updated' );
		}

		// Output settings form
		?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <form action="options.php" method="post">
				<?php
				settings_fields( 'smarty_streets_woo_settings' );
				do_settings_sections( 'smarty-streets-woo' );
				submit_button( __( 'Save Settings', 'smarty-streets-woo' ) );
				?>
            </form>

            <div class="smarty-streets-woo-test-section">
                <h2><?php _e( 'Test Your API Connection', 'smarty-streets-woo' ); ?></h2>
                <p><?php _e( 'Use this form to test your Smarty Streets API connection.', 'smarty-streets-woo' ); ?></p>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php _e( 'Street Address', 'smarty-streets-woo' ); ?></th>
                        <td><input type="text" id="test_street" value="1600 Amphitheatre Parkway" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e( 'City', 'smarty-streets-woo' ); ?></th>
                        <td><input type="text" id="test_city" value="Mountain View" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e( 'State', 'smarty-streets-woo' ); ?></th>
                        <td><input type="text" id="test_state" value="CA" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e( 'ZIP Code', 'smarty-streets-woo' ); ?></th>
                        <td><input type="text" id="test_zip" value="94043" class="regular-text"></td>
                    </tr>
                </table>

                <p class="submit">
                    <button type="button" id="test_api_connection" class="button button-primary"><?php _e( 'Test Connection', 'smarty-streets-woo' ); ?></button>
                </p>

                <div id="test_api_results" style="display: none; margin-top: 20px; padding: 15px; background-color: #f8f8f8; border: 1px solid #ddd; border-radius: 4px;">
                    <h3><?php _e( 'API Response', 'smarty-streets-woo' ); ?></h3>
                    <pre id="test_api_response"></pre>
                </div>
            </div>
        </div>

        <script>
            jQuery(document).ready(function ($) {
                $('#test_api_connection').on('click', function () {
                    var data = {
                        action: 'validate_address',
                        street: $('#test_street').val(),
                        city: $('#test_city').val(),
                        state: $('#test_state').val(),
                        zip: $('#test_zip').val(),
                        country: 'US',
                        nonce: '<?php echo wp_create_nonce( 'smarty-streets-woo' ); ?>',
                        test_mode: true
                    };

                    $(this).prop('disabled', true).text('<?php _e( 'Testing...', 'smarty-streets-woo' ); ?>');

                    $.post(ajaxurl, data, function (response) {
                        $('#test_api_results').show();
                        $('#test_api_response').html(JSON.stringify(response, null, 2));
                        $('#test_api_connection').prop('disabled', false).text('<?php _e( 'Test Connection', 'smarty-streets-woo' ); ?>');
                    })
                        .fail(function (xhr, status, error) {
                            $('#test_api_results').show();
                            $('#test_api_response').html(JSON.stringify({
                                error: error,
                                status: status,
                                response: xhr.responseText
                            }, null, 2));
                            $('#test_api_connection').prop('disabled', false).text('<?php _e( 'Test Connection', 'smarty-streets-woo' ); ?>');
                        });
                });
            });
        </script>
		<?php
	}

	/**
	 * Enqueue scripts and styles
	 */
	public function enqueue_scripts() {
		// Only enqueue on checkout page
		if ( ! is_checkout() ) {
			return;
		}
		$version = '1.0.5';
		// Enqueue main script
		wp_enqueue_script( 'smarty-streets-woo', plugin_dir_url( __FILE__ ) . 'js/smarty-streets-woo.js', array( 'jquery' ), $version, true );

		// Enqueue styles
		wp_enqueue_style( 'smarty-streets-woo', plugin_dir_url( __FILE__ ) . 'css/smarty-streets-woo.css', array(), $version );

		// Localize the script with data
		wp_localize_script( 'smarty-streets-woo', 'smartyStreetsWoo', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'smarty-streets-woo' ),
			'i18n'     => array(
				'use_recommended'   => __( 'Use Recommended', 'smarty-streets-woo' ),
				'use_your_address'  => __( 'Use Your Address', 'smarty-streets-woo' ),
				'you_entered'       => __( 'You Entered', 'smarty-streets-woo' ),
				'recommended'       => __( 'Recommended', 'smarty-streets-woo' ),
				'modal_title'       => __( 'Use recommended address instead?', 'smarty-streets-woo' ),
				'modal_description' => __( 'We suggest updating your address to ensure deliverability. If you have a suite, apartment or business name, please ensure you add it.', 'smarty-streets-woo' ),
			)
		) );
	}

	/**
	 * AJAX handler for address validation
	 */
	public function ajax_validate_address() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'smarty-streets-woo' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid nonce' ) );
			exit;
		}

		// Check if API credentials are configured
		if ( empty( $this->auth_id ) || empty( $this->auth_token ) ) {
			wp_send_json_error( array( 'message' => __( 'Smarty Streets API credentials are not configured. Please visit WooCommerce > Smarty Streets to set them up.', 'smarty-streets-woo' ) ) );
			exit;
		}

		// Get and sanitize address data
		$address_type = isset( $_POST['address_type'] ) ? sanitize_text_field( $_POST['address_type'] ) : 'billing';
		$address      = array(
			'street'  => isset( $_POST['street'] ) ? sanitize_text_field( $_POST['street'] ) : '',
			'city'    => isset( $_POST['city'] ) ? sanitize_text_field( $_POST['city'] ) : '',
			'state'   => isset( $_POST['state'] ) ? sanitize_text_field( $_POST['state'] ) : '',
			'zip'     => isset( $_POST['zip'] ) ? sanitize_text_field( $_POST['zip'] ) : '',
			'country' => isset( $_POST['country'] ) ? sanitize_text_field( $_POST['country'] ) : 'US',
		);

		// Check if this is a test from the admin page
		$test_mode = isset( $_POST['test_mode'] ) && $_POST['test_mode'];

		// Validate address with Smarty Streets API
		$validated_address = $this->validate_address_with_api( $address );

		if ( is_wp_error( $validated_address ) ) {
			wp_send_json_error( array( 'message' => $validated_address->get_error_message() ) );
			exit;
		}

		// If this is a test, return the full API response
		if ( $test_mode ) {
			wp_send_json_success( array(
				'status'       => 'test_success',
				'api_response' => $validated_address,
				'message'      => __( 'API connection successful!', 'smarty-streets-woo' )
			) );
			exit;
		}

		// If address validation was successful and returned suggestions
		if ( ! empty( $validated_address ) && isset( $validated_address[0] ) ) {
			$suggestion = $validated_address[0];

			// If the suggested address is different from the input
			if ( $this->is_address_different( $address, $suggestion ) ) {
				// Format both original and suggested addresses for display
				$original_formatted  = $this->format_address_for_display( $address );
				$suggested_formatted = $this->format_suggestion_for_display( $suggestion );

				// Prepare the data for returning to JS
				$response = array(
					'status'       => 'different',
					'original'     => array(
						'display' => $original_formatted,
						'data'    => $address
					),
					'suggested'    => array(
						'display' => $suggested_formatted,
						'data'    => $this->format_suggestion_for_form( $suggestion )
					),
					'address_type' => $address_type
				);

				wp_send_json_success( $response );
			} else {
				// Address is valid and matches what was entered
				wp_send_json_success( array(
					'status'  => 'valid',
					'message' => __( 'Address is valid', 'smarty-streets-woo' )
				) );
			}
		} else {
			// No suggestions or invalid address
			wp_send_json_error( array(
				'message' => __( 'Could not validate address', 'smarty-streets-woo' )
			) );
		}

		exit;
	}

	/**
	 * Validate address using Smarty Streets API
	 *
	 * @param array $address Address to validate
	 *
	 * @return array|WP_Error Validated address or error
	 */
	private function validate_address_with_api( $address ) {
		// Build the API endpoint
		$api_url = 'https://us-street.api.smarty.com/street-address';

		// Prepare query args
		$query_args = array(
			'auth-id'    => $this->auth_id,
			'auth-token' => $this->auth_token,
			'street'     => $address['street'],
			'city'       => $address['city'],
			'state'      => $address['state'],
			'zipcode'    => $address['zip'],
			'candidates' => 1,
			'match'      => 'invalid'
		);

		// Build the full URL
		$request_url = add_query_arg( $query_args, $api_url );

		// Make the request
		$response = wp_remote_get( $request_url, array(
			'timeout' => 30,
			'headers' => array(
				'Accept' => 'application/json'
			)
		) );
		// Check for errors
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		// Get the body and decode JSON
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			return new WP_Error( 'json_error', __( 'Error decoding API response', 'smarty-streets-woo' ) );
		}

		return $data;
	}

	/**
	 * Check if the suggested address is different from the entered address
	 *
	 * @param array $original Original address
	 * @param array $suggested Suggested address from API
	 *
	 * @return bool Whether addresses are different
	 */
	private function is_address_different( $original, $suggested ) {
		// Check DPV match code - if address is not confirmed deliverable, always flag it
		$analysis       = isset( $suggested['analysis'] ) ? $suggested['analysis'] : array();
		$dpv_match_code = isset( $analysis['dpv_match_code'] ) ? $analysis['dpv_match_code'] : '';

		if ( empty( $dpv_match_code ) || $dpv_match_code === 'N' ) {
			return true;
		}

		// Get components from the suggested address
		$components    = isset( $suggested['components'] ) ? $suggested['components'] : array();
		$delivery_line = isset( $suggested['delivery_line_1'] ) ? $suggested['delivery_line_1'] : '';

		// Extract values from components
		$suggested_state = isset( $components['state_abbreviation'] ) ? $components['state_abbreviation'] : '';
		$suggested_city  = isset( $components['city_name'] ) ? $components['city_name'] : '';
		$suggested_zip   = isset( $components['zipcode'] ) ? $components['zipcode'] : '';

		// Compare relevant parts of the address
		if ( strtolower( $original['state'] ) != strtolower( $suggested_state ) ) {
			return true;
		}

		if ( strtolower( $original['city'] ) != strtolower( $suggested_city ) ) {
			return true;
		}

		if ( $original['zip'] != $suggested_zip ) {
			return true;
		}

		// For street address, do a more fuzzy comparison
		$street_original  = preg_replace( '/[^a-zA-Z0-9]/', '', strtolower( $original['street'] ) );
		$street_suggested = preg_replace( '/[^a-zA-Z0-9]/', '', strtolower( $delivery_line ) );

		// If the street is completely different
		if ( levenshtein( $street_original, $street_suggested ) > ( strlen( $street_original ) * 0.3 ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Format the original address for display
	 *
	 * @param array $address Original address
	 *
	 * @return string Formatted address
	 */
	private function format_address_for_display( $address ) {
		$line1 = $address['street'];
		$line2 = sprintf( '%s, %s %s', $address['city'], $address['state'], $address['zip'] );

		return array(
			'line1' => $line1,
			'line2' => $line2
		);
	}

	/**
	 * Format the suggested address for display
	 *
	 * @param array $suggestion Suggested address from API
	 *
	 * @return array Formatted address for display
	 */
	private function format_suggestion_for_display( $suggestion ) {
		$line1 = isset( $suggestion['delivery_line_1'] ) ? $suggestion['delivery_line_1'] : '';

		$components = isset( $suggestion['components'] ) ? $suggestion['components'] : array();
		$city       = isset( $components['city_name'] ) ? $components['city_name'] : '';
		$state      = isset( $components['state_abbreviation'] ) ? $components['state_abbreviation'] : '';
		$zip        = isset( $components['zipcode'] ) ? $components['zipcode'] : '';

		$line2 = sprintf( '%s, %s %s', $city, $state, $zip );

		return array(
			'line1' => $line1,
			'line2' => $line2
		);
	}

	/**
	 * Format the suggested address for form fields
	 *
	 * @param array $suggestion Suggested address from API
	 *
	 * @return array Formatted address for form fields
	 */
	private function format_suggestion_for_form( $suggestion ) {
		$components = isset( $suggestion['components'] ) ? $suggestion['components'] : array();

		$address = array(
			'street'  => isset( $suggestion['delivery_line_1'] ) ? $suggestion['delivery_line_1'] : '',
			'city'    => isset( $components['city_name'] ) ? $components['city_name'] : '',
			'state'   => isset( $components['state_abbreviation'] ) ? $components['state_abbreviation'] : '',
			'zip'     => isset( $components['zipcode'] ) ? $components['zipcode'] : '',
			'country' => 'US' // Default to US as Smarty Streets is US-focused
		);

		return $address;
	}

	public function hpos_compatibility_declaration() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
}

// Initialize the plugin
new Smarty_Streets_WooCommerce();
