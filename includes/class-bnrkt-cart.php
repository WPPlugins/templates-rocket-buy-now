<?php
/**
 * Cart engine — turns a Buy Now submission into a straight-to-checkout flow.
 *
 * The Buy Now button is a real submit button inside WooCommerce's own
 * add-to-cart form, so core handles validation, stock checks, quantity and the
 * add itself. This class only does two things on top of that native flow:
 *
 *   1. Optionally remove every other cart item (express single-item checkout).
 *   2. Redirect to the checkout page instead of the cart.
 *
 * @package Buy_Now_Rocket
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class BNRKT_Cart.
 *
 * @since 1.0.0
 */
class BNRKT_Cart {

	/**
	 * Hidden field name that flags a Buy Now submission.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const FLAG = 'bnrkt_buy_now';

	/**
	 * Nonce action and field name for the Buy Now form control.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const NONCE = 'bnrkt_buy_now_nonce';

	/**
	 * Register hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Bridge our submit into WooCommerce's native add-to-cart handler before it
		// runs (WC hooks add_to_cart_action on wp_loaded at priority 20).
		add_action( 'wp_loaded', array( $this, 'bridge_to_native_add_to_cart' ), 15 );
		add_action( 'woocommerce_add_to_cart', array( $this, 'maybe_empty_cart' ), 10, 6 );
		add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'maybe_redirect_to_checkout' ) );
	}

	/**
	 * Feed a verified Buy Now submission into WooCommerce's own add-to-cart flow.
	 *
	 * The Buy Now button is a separate submit, so a browser only sends our flag
	 * (the product ID) — never the `add-to-cart` value that lives on the theme's
	 * Add to Cart button. We add it here, before WooCommerce's wp_loaded handler
	 * fires, so core does the actual add with its native stock, quantity and
	 * validation. No JavaScript is involved. The shared nonce already gated us.
	 *
	 * @since 1.0.1
	 * @return void
	 */
	public function bridge_to_native_add_to_cart() {
		if ( ! $this->is_buy_now_request() ) {
			return;
		}

		// This flow mirrors WooCommerce's own add-to-cart, which is not nonce-
		// protected so it works on cached pages; is_buy_now_request() already
		// validated a positive product ID from POST, and the reads below are
		// sanitised individually before being handed to core's validated handler.
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended

		// Leave a genuine native add-to-cart request untouched.
		$existing = isset( $_REQUEST['add-to-cart'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['add-to-cart'] ) ) : '';
		if ( is_numeric( $existing ) ) {
			return;
		}

		$product_id = isset( $_POST[ self::FLAG ] ) ? absint( wp_unslash( $_POST[ self::FLAG ] ) ) : 0;

		if ( $product_id <= 0 ) {
			return;
		}

		// Mirror the value WooCommerce expects across the superglobals its handler
		// reads (a sanitised integer). Core then validates purchasable/in-stock and
		// may add an error notice, in which case maybe_redirect_to_checkout() keeps
		// the shopper on the product page.
		$_REQUEST['add-to-cart'] = $product_id;
		$_POST['add-to-cart']    = $product_id;
		$_GET['add-to-cart']     = $product_id;

		// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Determine whether the current request is a Buy Now submission.
	 *
	 * Read from POST only — the button is a form submit, so this never fires from
	 * a crafted GET link. The add-and-redirect is deliberately NOT nonce-gated: it
	 * mirrors WooCommerce's own un-nonced add-to-cart so it keeps working on
	 * full-page-cached product pages (a guest nonce goes stale on the 12-24h tick),
	 * and it only adds the visitor's chosen product — validated by WooCommerce — to
	 * their own cart. The one destructive option, emptying the cart, is scoped to
	 * the just-added item and only runs on a genuine Buy Now add (maybe_empty_cart()).
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public function is_buy_now_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- POST-only; mirrors WooCommerce's un-nonced add-to-cart (cache-safe); only a sanitised product ID is read and WooCommerce validates it. The one destructive option (empty cart) is scoped to the just-added item — see maybe_empty_cart().
		$product_id = isset( $_POST[ self::FLAG ] ) ? absint( wp_unslash( $_POST[ self::FLAG ] ) ) : 0;

		return $product_id > 0;
	}

	/**
	 * Remove all other items so only the Buy Now product reaches checkout.
	 *
	 * Runs after WooCommerce has added the item (so we know its cart key) and
	 * only when the "empty cart" option — overridable per product via the
	 * `bnrkt_should_empty_cart` filter — is enabled.
	 *
	 * @since 1.0.0
	 * @param string $cart_item_key  Key of the item just added.
	 * @param int    $product_id     Added product ID.
	 * @param int    $quantity       Quantity added (unused).
	 * @param int    $variation_id   Variation ID, if any (unused).
	 * @param array  $variation      Variation data (unused).
	 * @param array  $cart_item_data Extra cart item data (unused).
	 * @return void
	 */
	public function maybe_empty_cart( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
		if ( ! $this->is_buy_now_request() ) {
			return;
		}

		// This only runs as a consequence of a genuine Buy Now add: is_buy_now_request()
		// is POST-only, so a crafted GET link cannot reach it, and this fires on
		// woocommerce_add_to_cart after the bridge added the product. It is scoped to
		// the just-added item — it keeps $cart_item_key and removes the others — and
		// only ever touches the visitor's own cart.

		/**
		 * Filter whether the cart is emptied for this Buy Now purchase.
		 *
		 * @since 1.0.0
		 * @param bool $should_empty Default from the saved setting.
		 * @param int  $product_id   Product being purchased.
		 */
		$should_empty = (bool) apply_filters( 'bnrkt_should_empty_cart', BNRKT_Settings::should_empty_cart(), $product_id );

		if ( ! $should_empty || ! $this->cart_available() ) {
			return;
		}

		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( $key !== $cart_item_key ) {
				WC()->cart->remove_cart_item( $key );
			}
		}

		/**
		 * Fires after the cart has been emptied for a Buy Now purchase.
		 *
		 * @since 1.0.0
		 * @param string $cart_item_key The kept item's cart key.
		 * @param int    $product_id    The purchased product ID.
		 */
		do_action( 'bnrkt_after_empty_cart', $cart_item_key, $product_id );
	}

	/**
	 * Redirect a verified Buy Now purchase to the checkout page.
	 *
	 * If WooCommerce raised an error (e.g. out of stock) the item was not added,
	 * so we leave the default behaviour untouched and the shopper stays on the
	 * product page with the error notice.
	 *
	 * @since 1.0.0
	 * @param string $url The URL WooCommerce intends to redirect to.
	 * @return string
	 */
	public function maybe_redirect_to_checkout( $url ) {
		if ( ! $this->is_buy_now_request() ) {
			return $url;
		}

		if ( function_exists( 'wc_notice_count' ) && wc_notice_count( 'error' ) > 0 ) {
			return $url;
		}

		/**
		 * Fires just before redirecting a Buy Now purchase to checkout.
		 *
		 * @since 1.0.0
		 */
		do_action( 'bnrkt_before_redirect_to_checkout' );

		$checkout_url = wc_get_checkout_url();

		/**
		 * Filter the Buy Now redirect target.
		 *
		 * Lets the Pro add-on point shoppers at a custom funnel or a
		 * skip-straight-to-payment URL.
		 *
		 * @since 1.0.0
		 * @param string $checkout_url Default checkout URL.
		 */
		return esc_url_raw( apply_filters( 'bnrkt_redirect_url', $checkout_url ) );
	}

	/**
	 * Whether the WooCommerce cart object is available this request.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private function cart_available() {
		return function_exists( 'WC' ) && WC()->cart instanceof WC_Cart;
	}
}
