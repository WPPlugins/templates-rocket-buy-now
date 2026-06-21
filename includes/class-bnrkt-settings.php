<?php
/**
 * Settings model — the single source of truth for plugin options.
 *
 * Admin code writes through this class and front-end code reads through it, so
 * neither side ever handles raw option keys. Adding a new option means editing
 * one place: the defaults map below (plus the sanitiser).
 *
 * @package Buy_Now_Rocket
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class BNRKT_Settings.
 *
 * Stateless helper: all methods are static and read/write the single option
 * array stored under BNRKT_OPTION_KEY.
 *
 * @since 1.0.0
 */
class BNRKT_Settings {

	/**
	 * Runtime cache of the merged settings for the current request.
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default values for every setting.
	 *
	 * The `bnrkt_settings_defaults` filter lets the Pro add-on register the
	 * defaults of any options it introduces without forking this file.
	 *
	 * @since 1.0.0
	 * @return array Associative array of default settings.
	 */
	public static function get_defaults() {
		$defaults = array(
			'enabled'           => 'yes',
			'button_text'       => 'Buy Now',
			'position'          => 'after',
			'empty_cart'        => 'no',
			'hide_add_to_cart'  => 'no',
			'style'             => 'theme',
			'bg_color'          => '#80e040',
			'text_color'        => '#0a0f1a',
		);

		/**
		 * Filter the default settings.
		 *
		 * @since 1.0.0
		 * @param array $defaults Default settings keyed by option name.
		 */
		return (array) apply_filters( 'bnrkt_settings_defaults', $defaults );
	}

	/**
	 * Return the full settings array, merged over defaults and cached.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	public static function get_all() {
		if ( null === self::$cache ) {
			$stored      = get_option( BNRKT_OPTION_KEY, array() );
			$stored      = is_array( $stored ) ? $stored : array();
			self::$cache = wp_parse_args( $stored, self::get_defaults() );
		}

		return self::$cache;
	}

	/**
	 * Return a single setting value.
	 *
	 * @since 1.0.0
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback when the key is unknown.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::get_all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Whether the Buy Now button is globally enabled.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function is_enabled() {
		return 'yes' === self::get( 'enabled' );
	}

	/**
	 * The label shown on the button.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function get_button_text() {
		$text = (string) self::get( 'button_text' );

		return '' !== $text ? $text : 'Buy Now';
	}

	/**
	 * Where to place the button relative to the Add to Cart button.
	 *
	 * @since 1.0.0
	 * @return string Either 'before' or 'after'.
	 */
	public static function get_position() {
		return 'before' === self::get( 'position' ) ? 'before' : 'after';
	}

	/**
	 * Button style: inherit the theme or apply custom colours.
	 *
	 * @since 1.0.0
	 * @return string Either 'theme' or 'custom'.
	 */
	public static function get_style() {
		return 'custom' === self::get( 'style' ) ? 'custom' : 'theme';
	}

	/**
	 * Custom button background colour (hex).
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function get_bg_color() {
		$color = sanitize_hex_color( (string) self::get( 'bg_color' ) );

		return $color ? $color : '#80e040';
	}

	/**
	 * Custom button text colour (hex).
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function get_text_color() {
		$color = sanitize_hex_color( (string) self::get( 'text_color' ) );

		return $color ? $color : '#0a0f1a';
	}

	/**
	 * Whether the cart should be emptied before a direct purchase.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function should_empty_cart() {
		return 'yes' === self::get( 'empty_cart' );
	}

	/**
	 * Whether the theme's Add to Cart button should be hidden on product pages
	 * where the Buy Now button is shown, leaving Buy Now as the only action.
	 *
	 * @since 1.0.1
	 * @return bool
	 */
	public static function should_hide_add_to_cart() {
		return 'yes' === self::get( 'hide_add_to_cart' );
	}

	/**
	 * Sanitise the settings array before it is written to the database.
	 *
	 * Registered as the `sanitize_callback` for the option, so it runs inside
	 * the core Settings API save flow (nonce and capability already verified by
	 * options.php). Every value is whitelisted — unknown input is discarded.
	 *
	 * @since 1.0.0
	 * @param mixed $input Raw input from the settings form.
	 * @return array Clean settings array safe for storage.
	 */
	public static function sanitize( $input ) {
		$defaults = self::get_defaults();
		$input    = is_array( $input ) ? $input : array();
		$clean    = array();

		$clean['enabled']          = ( isset( $input['enabled'] ) && 'yes' === $input['enabled'] ) ? 'yes' : 'no';
		$clean['empty_cart']       = ( isset( $input['empty_cart'] ) && 'yes' === $input['empty_cart'] ) ? 'yes' : 'no';
		$clean['hide_add_to_cart'] = ( isset( $input['hide_add_to_cart'] ) && 'yes' === $input['hide_add_to_cart'] ) ? 'yes' : 'no';

		$text                 = isset( $input['button_text'] ) ? sanitize_text_field( $input['button_text'] ) : '';
		$clean['button_text'] = '' !== $text ? $text : $defaults['button_text'];

		$position           = isset( $input['position'] ) ? sanitize_key( $input['position'] ) : '';
		$clean['position']  = in_array( $position, array( 'before', 'after' ), true ) ? $position : $defaults['position'];

		$style          = isset( $input['style'] ) ? sanitize_key( $input['style'] ) : '';
		$clean['style'] = in_array( $style, array( 'theme', 'custom' ), true ) ? $style : $defaults['style'];

		$bg                 = isset( $input['bg_color'] ) ? sanitize_hex_color( $input['bg_color'] ) : '';
		$clean['bg_color']  = $bg ? $bg : $defaults['bg_color'];

		$text                = isset( $input['text_color'] ) ? sanitize_hex_color( $input['text_color'] ) : '';
		$clean['text_color'] = $text ? $text : $defaults['text_color'];

		/**
		 * Filter the sanitised settings before they are stored.
		 *
		 * Lets the Pro add-on sanitise and append its own option keys.
		 *
		 * @since 1.0.0
		 * @param array $clean Sanitised core settings.
		 * @param array $input Raw submitted input.
		 */
		$clean = (array) apply_filters( 'bnrkt_sanitize_settings', $clean, $input );

		// Reset the request cache so reads reflect the new values immediately.
		self::$cache = null;

		return $clean;
	}
}
