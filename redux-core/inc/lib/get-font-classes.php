<?php
/**
 * Get Font Awesome font classes.
 *
 * Used with Gulp compiler to pull Font Awesome font class names
 * and compile them into a function to be used with icon_Select field.
 *
 * @package Redux
 * @author  Kevin Provance <kevin.provance@gmail.com>
 *
 * @version 4.5.20
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$redux_fa_icons = redux_fa_icons();

if ( '' === $redux_fa_icons ) {
	fwrite( STDERR, 'Unable to retrieve the Font Awesome metadata. The icon list was left untouched.' . PHP_EOL ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- This is a dev only file.
	exit( 1 );
}

$redux_output  = '<?php' . "\r";
$redux_output .= '/**' . "\r";
$redux_output .= ' * Redux Icon Select Font Awesome 6 Free icon array.' . "\r";
$redux_output .= ' *' . "\r";
$redux_output .= ' * @package Redux' . "\r";
$redux_output .= ' * @author  Kevin Provance <kevin.provance@gmail.com>' . "\r";
$redux_output .= ' */' . "\r\r";
$redux_output .= "defined( 'ABSPATH' ) || exit;\r\r";
$redux_output .= '';
$redux_output .= "if ( ! function_exists( 'redux_icon_select_fa_6_free' ) ) {\r\r";
$redux_output .= "\t" . '/**' . "\r";
$redux_output .= "\t" . ' * Array of free Font Awesome 6 icons.' . "\r";
$redux_output .= "\t" . ' *' . "\r";
$redux_output .= "\t" . ' * @return array' . "\r";
$redux_output .= "\t" . ' */' . "\r";
$redux_output .= "\t" . 'function redux_icon_select_fa_6_free(): array {' . "\r";
$redux_output .= "\t\t" . 'return array( ' . $redux_fa_icons . ' );' . "\r";
$redux_output .= "\t" . '}' . "\r";
$redux_output .= '}' . "\r";

// phpcs:ignore PluginCheck.CodeAnalysis.WriteFile.PluginDirectoryWrite -- This is a dev only file.
file_put_contents( dirname( __DIR__ ) . '/lib/font-awesome-6-free.php', $redux_output );

/**
 * Get Font Awesome metadata.
 *
 * @return string Comma separated, quoted list of icon classes. Empty string on failure.
 */
function redux_fa_icons(): string {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- This is a dev only file.
	$content = file_get_contents( 'https://raw.githubusercontent.com/FortAwesome/Font-Awesome/6.x/metadata/icons.json' );

	if ( false === $content ) {
		return '';
	}

	$json = json_decode( $content );

	if ( ! is_object( $json ) ) {
		return '';
	}

	$icons = array();

	foreach ( $json as $icon => $value ) {
		if ( ! preg_match( '/^[a-z0-9-]+$/D', (string) $icon ) || ! isset( $value->styles ) || ! is_array( $value->styles ) ) {
			continue;
		}

		foreach ( $value->styles as $style ) {
			if ( ! is_string( $style ) || ! preg_match( '/^[a-z]+$/D', $style ) ) {
				continue;
			}

			$icons[] = "'fa" . substr( $style, 0, 1 ) . ' fa-' . $icon . "'";
		}
	}

	return implode( ', ', $icons );
}
