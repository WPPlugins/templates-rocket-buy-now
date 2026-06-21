<?php
/**
 * Front-end: renders the Buy Now button on the single product page.
 *
 * @package Buy_Now_Rocket
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class BNRKT_Public.
 *
 * @since 1.0.0
 */
class BNRKT_Public {

	/**
	 * Hook the button render and asset loading, unless globally disabled.
	 *
	 * The button is attached either before or after the Add to Cart button —
	 * both hooks fire inside WooCommerce's add-to-cart form, which is exactly
	 * where a submit button needs to live.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		if ( ! BNRKT_Settings::is_enabled() ) {
			return;
		}

		$hook = ( 'before' === BNRKT_Settings::get_position() )
			? 'woocommerce_before_add_to_cart_button'
			: 'woocommerce_after_add_to_cart_button';

		add_action( $hook, array( $this, 'render_button' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Output the Buy Now button.
	 *
	 * Renders only for supported, purchasable, in-stock products. The nonce
	 * field is core-generated (safe to echo); the button markup is filtered for
	 * extensibility and run through wp_kses_post on output.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_button() {
		$product = $this->get_current_product();

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		if ( ! $this->is_supported( $product ) ) {
			return;
		}

		if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return;
		}

		/**
		 * Filter whether the button is shown for this product.
		 *
		 * @since 1.0.0
		 * @param bool       $show    Whether to render the button.
		 * @param WC_Product $product Current product.
		 */
		if ( ! apply_filters( 'bnrkt_show_button', true, $product ) ) {
			return;
		}

		/**
		 * Filter the button label for this product.
		 *
		 * @since 1.0.0
		 * @param string     $text    Configured button text.
		 * @param WC_Product $product Current product.
		 */
		$text = apply_filters( 'bnrkt_button_text', BNRKT_Settings::get_button_text(), $product );

		/**
		 * Fires just before the button markup is output (inside the cart form).
		 *
		 * @since 1.0.0
		 * @param WC_Product $product Current product.
		 */
		do_action( 'bnrkt_before_button', $product );

		$position = BNRKT_Settings::get_position();

		// The value carries the product ID so the cart engine can bridge it into
		// WooCommerce's native add-to-cart handler (the theme's add-to-cart value
		// is not submitted when this separate button is the one clicked).
		$button = sprintf(
			'<button type="submit" name="%1$s" value="%4$d" class="button alt bnrkt-buy-now bnrkt-buy-now--%3$s">%2$s</button>',
			esc_attr( BNRKT_Cart::FLAG ),
			esc_html( $text ),
			esc_attr( $position ),
			absint( $product->get_id() )
		);

		/**
		 * Filter the full button markup.
		 *
		 * Output is run through wp_kses() with an explicit allow-list, so add-ons
		 * must return already-escaped, safe HTML using the permitted tags.
		 *
		 * @since 1.0.0
		 * @param string     $button  Default button HTML.
		 * @param WC_Product $product Current product.
		 * @param string     $text    Resolved button label.
		 */
		$button = apply_filters( 'bnrkt_button_html', $button, $product, $text );

		echo wp_kses( $button, self::allowed_button_html() );

		/**
		 * Fires right after the button markup is output.
		 *
		 * @since 1.0.0
		 * @param WC_Product $product Current product.
		 */
		do_action( 'bnrkt_after_button', $product );
	}

	/**
	 * Enqueue the button stylesheet, only where the button can appear.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		$product = $this->get_current_product();

		if ( ! $product instanceof WC_Product || ! $this->is_supported( $product ) ) {
			return;
		}

		wp_enqueue_style(
			'bnrkt-buy-now',
			BNRKT_PLUGIN_URL . 'public/css/templates-rocket-buy-now.css',
			array(),
			BNRKT_VERSION
		);

		// In "theme" mode the button inherits the theme's own .button styling and
		// no colours are printed at all. Custom mode adds the two chosen colours
		// through the enqueue API (wp_add_inline_style), never echoed directly.
		if ( 'custom' === BNRKT_Settings::get_style() ) {
			$bg   = BNRKT_Settings::get_bg_color();
			$text = BNRKT_Settings::get_text_color();

			$css = sprintf(
				'.woocommerce .bnrkt-buy-now.button.alt,.bnrkt-buy-now.button.alt{background-color:%1$s;border-color:%1$s;color:%2$s;}.woocommerce .bnrkt-buy-now.button.alt:hover,.woocommerce .bnrkt-buy-now.button.alt:focus,.bnrkt-buy-now.button.alt:hover,.bnrkt-buy-now.button.alt:focus{background-color:%1$s;border-color:%1$s;color:%2$s;opacity:0.9;}',
				$bg,
				$text
			);

			wp_add_inline_style( 'bnrkt-buy-now', $css );
		}

		// "Buy Now only" mode: hide the theme's Add to Cart submit on this product
		// page so Buy Now is the single action. The Buy Now button is a separate
		// submit inside the same form, so it keeps working. Scoped to the Buy Now
		// button's own context — never the cart/checkout pages — and only printed
		// here, where we already know the button renders for a supported product.
		if ( BNRKT_Settings::should_hide_add_to_cart() ) {
			wp_add_inline_style(
				'bnrkt-buy-now',
				'.single-product form.cart .single_add_to_cart_button:not(.bnrkt-buy-now){display:none!important;}'
			);
		}
	}

	/**
	 * Whether the button can be shown for this product type.
	 *
	 * Supports simple and variable products — both are driven by WooCommerce's
	 * native add-to-cart handling, so the button is just a submit inside the
	 * existing cart/variations form. Grouped and external products do not map to
	 * a single Buy Now action, so they render no button (never an error). The
	 * `bnrkt_supported_product_types` filter lets add-ons adjust the list.
	 *
	 * @since 1.0.0
	 * @param WC_Product $product Product to test.
	 * @return bool
	 */
	private function is_supported( WC_Product $product ) {
		/**
		 * Filter the list of supported product types.
		 *
		 * @since 1.0.0
		 * @param string[] $types Supported product type slugs.
		 */
		$types = (array) apply_filters( 'bnrkt_supported_product_types', array( 'simple', 'variable' ) );

		return in_array( $product->get_type(), $types, true );
	}

	/**
	 * Explicit wp_kses allow-list for the button markup.
	 *
	 * Guarantees the submit button survives sanitisation regardless of the
	 * core post tag list, and gives extensions a clear set of permitted tags.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	private static function allowed_button_html() {
		return array(
			'button' => array(
				'type'     => true,
				'name'     => true,
				'value'    => true,
				'class'    => true,
				'id'       => true,
				'disabled' => true,
			),
			'span'   => array( 'class' => true ),
			'em'     => array( 'class' => true ),
			'strong' => array( 'class' => true ),
			'i'      => array( 'class' => true ),
		);
	}

	/**
	 * Resolve the product for the current product page.
	 *
	 * @since 1.0.0
	 * @return WC_Product|null
	 */
	private function get_current_product() {
		global $product;

		if ( $product instanceof WC_Product ) {
			return $product;
		}

		$resolved = wc_get_product( get_the_ID() );

		return $resolved instanceof WC_Product ? $resolved : null;
	}
}
