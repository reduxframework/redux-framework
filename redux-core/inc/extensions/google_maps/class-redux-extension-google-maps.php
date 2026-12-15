<?php
/**
 * Redux Google Maps Extension Class
 *
 * @package Redux
 * @author  Kevin Provance <kevin.provance@gmail.com>
 * @class   Redux_Extension_Google_Maps
 * @version 4.4.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redux_Extension_Google_Maps' ) ) {

	/**
	 * Class ReduxFramework_extension_google_maps
	 */
	class Redux_Extension_Google_Maps extends Redux_Extension_Abstract {

		/**
		 * Extension version.
		 *
		 * @var string
		 */
		public static $version = '4.4.19';

		/**
		 * Extension friendly name.
		 *
		 * @var string
		 */
		public string $extension_name = 'Google Maps';

		/**
		 * ReduxFramework_extension_google_maps constructor.
		 *
		 * @param ReduxFramework $redux ReduxFramework object.
		 */
		public function __construct( $redux ) {
			parent::__construct( $redux, __FILE__ );

			$this->add_field( 'google_maps' );
		}

		/**
		 * Sanitize google_maps values on save.
		 * Called by Redux_Validation for every save path (options panel, users, metaboxes, taxonomy).
		 *
		 * @param array $plugin_options Options being saved.
		 * @param array $field          Field definition.
		 * @param array $sections       Sections array.
		 *
		 * @return array
		 */
		public function _validate_values( array $plugin_options, array $field, array $sections ): array { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
			if ( empty( $field['id'] ) || ! isset( $plugin_options[ $field['id'] ] ) || ! is_array( $plugin_options[ $field['id'] ] ) ) {
				return $plugin_options;
			}

			if ( isset( $plugin_options[ $field['id'] ]['marker_info'] ) ) {
				if ( ! class_exists( 'Redux_Google_Maps' ) ) {
					require_once __DIR__ . '/google_maps/class-redux-google-maps.php';
				}

				$plugin_options[ $field['id'] ]['marker_info'] = Redux_Google_Maps::sanitize_marker_info( $plugin_options[ $field['id'] ]['marker_info'] );
			}

			return $plugin_options;
		}
	}
}
