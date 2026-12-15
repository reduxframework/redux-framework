<?php
/**
 * Redux Extension Abstract
 *
 * @class   Redux_Extension_Abstract
 * @version 4.0.0
 * @package Redux Framework/Classes
 * @noinspection PhpUnused
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Redux_Extension_Abstract
 * An abstract class to make the writing of redux extensions easier by allowing users to extend this class
 *
 * @see the samples directory to find a usage example
 */
abstract class Redux_Extension_Abstract {
	/**
	 * The version of the extension (This is a default value you may want to override it)
	 *
	 * @var string
	 */
	public static $version = '1.0.0';

	/**
	 * The extension URL.
	 *
	 * @var string
	 */
	protected string $extension_url;

	/**
	 * The extension dir.
	 *
	 * @var string
	 */
	protected string $extension_dir;

	/**
	 * The instance of the extension
	 *
	 * @var null|object
	 */
	protected static ?object $instance;

	/**
	 * The extension's file
	 *
	 * @var string
	 */
	protected $file;

	/**
	 * The redux framework instance that spawned the extension.
	 *
	 * @var ReduxFramework|null
	 */
	public ?ReduxFramework $parent;

	/**
	 * The ReflectionClass of the extension
	 *
	 * @var ReflectionClass
	 */
	protected ReflectionClass $reflection_class;

	/**
	 * Options defaults.
	 *
	 * @var null|array
	 */
	public array $options_defaults = array();

	/**
	 * Redux_Extension_Abstract constructor.
	 *
	 * @param ReduxFramework $redux ReduxFramework pointer.
	 * @param string         $file  Extension file.
	 */
	public function __construct( ReduxFramework $redux, string $file = '' ) {
		$this->parent = $redux;

		// If the file is not given, make sure we have one.
		if ( empty( $file ) ) {
			$file = $this->get_reflection()->getFileName();
		}

		$this->file = $file;

		$this->extension_dir = trailingslashit( str_replace( '\\', '/', dirname( $file ) ) );

		$plugin_info = Redux_Functions_Ex::is_inside_plugin( $this->file );

		if ( false !== $plugin_info ) {
			$this->extension_url = trailingslashit( dirname( $plugin_info['url'] ) );
		} else {
			$theme_info = Redux_Functions_Ex::is_inside_theme( $this->file );
			if ( false !== $theme_info ) {
				$this->extension_url = trailingslashit( dirname( $theme_info['url'] ) );
			}
		}

		static::$instance = $this;
	}

	/**
	 * Get the reflection class of the extension.
	 *
	 * @return ReflectionClass
	 */
	protected function get_reflection(): ReflectionClass {
		if ( ! isset( $this->reflection_class ) ) {
			$this->reflection_class = new ReflectionClass( $this );
		}

		return $this->reflection_class;
	}

	/**
	 * Return extension version.
	 *
	 * @return string
	 */
	public static function get_version(): string {
		return static::$version;
	}

	/**
	 * Returns extension instance.
	 *
	 * @return object
	 */
	public static function get_instance(): object {
		return static::$instance;
	}

	/**
	 * Return extension dir.
	 *
	 * @return string
	 */
	public function get_dir(): string {
		return $this->extension_dir;
	}

	/**
	 * Returns extension URL
	 *
	 * @return string
	 */
	public function get_url(): string {
		return $this->extension_url;
	}

	/**
	 * Adds the local field. (The use of add_field is recommended).
	 *
	 * @param string $field_name Name of field.
	 */
	protected function add_overload_field_filter( string $field_name ) {
		// phpcs:ignore WordPress.NamingConventions.ValidHookName
		add_filter( 'redux/' . $this->parent->args['opt_name'] . '/field/class/' . $field_name, array( &$this, 'overload_field_path' ), 10, 2 );
	}

	/**
	 * Adds the local field to the extension and register it in the builder.
	 *
	 * @param string $field_name Name of field.
	 */
	protected function add_field( string $field_name ) {
		$class = $this->get_reflection()->getName();

		// phpcs:ignore WordPress.NamingConventions.ValidHookName
		add_filter(
			'redux/fields',
			function ( $classes ) use ( $field_name, $class ) {
				$classes[ $field_name ] = $class;

				return $classes;
			}
		);

		$this->add_overload_field_filter( $field_name );
	}

	/**
	 * Overload a field path.
	 *
	 * @param string $file  Extension file.
	 * @param array  $field Field array.
	 *
	 * @return string
	 */
	public function overload_field_path( string $file, array $field ): string {
		$filename_fix = str_replace( '_', '-', $field['type'] );

		$files = array(
			trailingslashit( dirname( $this->file ) ) . $field['type'] . DIRECTORY_SEPARATOR . 'field_' . $field['type'] . '.php',
			trailingslashit( dirname( $this->file ) ) . $field['type'] . DIRECTORY_SEPARATOR . 'class-redux-' . $filename_fix . '.php',
		);

		return Redux_Functions::file_exists_ex( $files );
	}

	/**
	 * Sets the minimum version of Redux to use.  Displays a notice if requirements are not met.
	 *
	 * @param string $min_version       Minimum version to evaluate.
	 * @param string $extension_version Extension version number.
	 * @param string $friendly_name     Friend extension name for notice display.
	 *
	 * @return bool
	 */
	public function is_minimum_version( string $min_version = '', string $extension_version = '', string $friendly_name = '' ): bool {
		$redux_ver = Redux_Core::$version;

		if ( '' !== $min_version ) {
			if ( version_compare( $redux_ver, $min_version ) < 0 ) {
				// translators: %1$s Extension friendly name. %2$s: minimum Redux version.
				$msg = '<strong>' . sprintf( esc_html__( 'The %1$s extension requires Redux Framework version %2$s or higher.', 'redux-framework' ), $friendly_name, $min_version ) . '</strong>&nbsp;&nbsp;' . esc_html__( 'You are currently running Redux Framework version ', 'redux-framework' ) . ' ' . $redux_ver . '.<br/><br/>' . esc_html__( 'This field will not render in your option panel, and features of this extension will not be available until the latest version of Redux Framework has been installed.', 'redux-framework' );

				$data = array(
					'parent'  => $this->parent,
					'type'    => 'error',
					'msg'     => $msg,
					'id'      => $this->extension_name . '_notice_' . $extension_version,
					'dismiss' => false,
				);

				if ( method_exists( 'Redux_Admin_Notices', 'set_notice' ) ) {
					Redux_Admin_Notices::set_notice( $data );
				} else {
					echo '<div class="error">';
					echo '<p>';
					echo $msg; // phpcs:ignore WordPress.Security.EscapeOutput
					echo '</p>';
					echo '</div>';
				}

				return false;
			}
		}

		return true;
	}

	/**
	 * Collect the declared fields across a set of containers, applying the
	 * container, section and field permission checks.
	 *
	 * @param array    $containers        Container definitions (boxes, terms, profiles), each with a `sections` array.
	 * @param bool     $check_permissions Optional. Whether to apply the permission checks. Default true.
	 * @param callable $resolve_option    Optional. Callback resolving the current value for a field id.
	 *
	 * @return array
	 */
	public function collect_declared_fields( array $containers, bool $check_permissions = true, ?callable $resolve_option = null ): array {
		$result = array( 'allowed' => array(), 'options' => array(), 'defaults' => array() );

		foreach ( $containers as $container ) {
			if ( empty( $container['sections'] ) || ! is_array( $container['sections'] ) ) {
				continue;
			}

			if ( $check_permissions && ! empty( $container['permissions'] ) && ! Redux_Helpers::current_user_can( $container['permissions'] ) ) {
				continue;
			}

			foreach ( $container['sections'] as $section ) {
				if ( empty( $section['fields'] ) || ! is_array( $section['fields'] ) ) {
					continue;
				}

				if ( $check_permissions && ! empty( $section['permissions'] ) && ! Redux_Helpers::current_user_can( $section['permissions'] ) ) {
					continue;
				}

				foreach ( $section['fields'] as $field ) {
					if ( empty( $field['id'] ) ) {
						continue;
					}

					if ( $check_permissions && ! empty( $field['permissions'] ) && ! Redux_Helpers::current_user_can( $field['permissions'] ) ) {
						continue;
					}

					$result['allowed'][ $field['id'] ] = true;

					if ( $resolve_option ) {
						$result['options'][ $field['id'] ]  = $resolve_option( $field['id'] );
						$result['defaults'][ $field['id'] ] = $this->options_defaults[ $field['id'] ] ?? '';
					}

					$sub_fields = array();
					$type       = $field['type'] ?? '';

					if ( 'repeater' === $type && empty( $field['group_values'] ) && ! empty( $field['fields'] ) && is_array( $field['fields'] ) ) {
						$sub_fields = $field['fields'];
					} elseif ( 'tabbed' === $type && ! empty( $field['tabs'] ) && is_array( $field['tabs'] ) ) {
						foreach ( $field['tabs'] as $tab ) {
							if ( ! empty( $tab['fields'] ) && is_array( $tab['fields'] ) ) {
								$sub_fields = array_merge( $sub_fields, $tab['fields'] );
							}
						}
					}

					foreach ( $sub_fields as $sub_field ) {
						if ( empty( $sub_field['id'] ) ) {
							continue;
						}

						if ( $check_permissions && ! empty( $sub_field['permissions'] ) && ! Redux_Helpers::current_user_can( $sub_field['permissions'] ) ) {
							continue;
						}

						$result['allowed'][ $sub_field['id'] ] = true;

						if ( $resolve_option ) {
							$result['options'][ $sub_field['id'] ]  = $resolve_option( $sub_field['id'] );
							$result['defaults'][ $sub_field['id'] ] = $this->options_defaults[ $sub_field['id'] ] ?? '';
						}
					}
				}
			}
		}

		return $result;
	}
}

if ( ! class_exists( 'Redux_Abstract_Extension' ) ) {
	class_alias( 'Redux_Extension_Abstract', 'Redux_Abstract_Extension' );
}
