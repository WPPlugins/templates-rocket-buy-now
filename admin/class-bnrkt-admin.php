<?php
/**
 * Admin: settings screen under the WooCommerce menu.
 *
 * Uses the WordPress Settings API for storage (so options.php handles the nonce,
 * capability check and the registered sanitiser) while rendering a custom,
 * on-brand layout for a premium feel.
 *
 * @package Buy_Now_Rocket
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class BNRKT_Admin.
 *
 * @since 1.0.0
 */
class BNRKT_Admin {

	/**
	 * Settings group passed to register_setting() and settings_fields().
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const GROUP = 'bnrkt_settings_group';

	/**
	 * Admin page slug.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const PAGE = 'templates-rocket-buy-now';

	/**
	 * Capability required to view and save settings.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const CAP = 'manage_woocommerce';

	/**
	 * Hook suffix of our settings screen, for asset gating.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private $screen_id = '';

	/**
	 * Register admin hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . BNRKT_PLUGIN_BASENAME, array( $this, 'action_links' ) );
		// options.php defaults to manage_options; align it with the page cap so
		// shop managers (manage_woocommerce) can save these settings too.
		add_filter( 'option_page_capability_' . self::GROUP, array( $this, 'settings_capability' ) );
	}

	/**
	 * Capability required by options.php to save this option group.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public function settings_capability() {
		return self::CAP;
	}

	/**
	 * Add the settings page under the WooCommerce menu.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function add_menu() {
		$this->screen_id = (string) add_submenu_page(
			'woocommerce',
			__( 'Templates Rocket Buy Now', 'templates-rocket-buy-now' ),
			__( 'Templates Rocket Buy Now', 'templates-rocket-buy-now' ),
			self::CAP,
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register the option and its sanitiser with the Settings API.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::GROUP,
			BNRKT_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'BNRKT_Settings', 'sanitize' ),
				'default'           => BNRKT_Settings::get_defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Enqueue the admin stylesheet only on our settings screen.
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->screen_id ) {
			return;
		}

		wp_enqueue_style(
			'bnrkt-admin',
			BNRKT_PLUGIN_URL . 'admin/assets/admin.css',
			array(),
			BNRKT_VERSION
		);

		wp_enqueue_script(
			'bnrkt-admin',
			BNRKT_PLUGIN_URL . 'admin/assets/admin.js',
			array(),
			BNRKT_VERSION,
			true
		);
	}

	/**
	 * Add Settings and (when Pro is absent) Get Pro links to the plugins row.
	 *
	 * @since 1.0.0
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ),
			esc_html__( 'Settings', 'templates-rocket-buy-now' )
		);
		array_unshift( $links, $settings );

		if ( ! bnrkt_is_pro() ) {
			$links['bnrkt_pro'] = sprintf(
				'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
				esc_url( 'https://templatesrocket.com/buy-now-rocket' ),
				esc_html__( 'Get Pro', 'templates-rocket-buy-now' )
			);
		}

		return $links;
	}

	/**
	 * Render the settings page.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'templates-rocket-buy-now' ) );
		}

		$enabled      = BNRKT_Settings::is_enabled();
		$button_text  = BNRKT_Settings::get_button_text();
		$position     = BNRKT_Settings::get_position();
		$style        = BNRKT_Settings::get_style();
		$bg_color     = BNRKT_Settings::get_bg_color();
		$text_color   = BNRKT_Settings::get_text_color();
		$empty_cart   = BNRKT_Settings::should_empty_cart();
		$hide_add     = BNRKT_Settings::should_hide_add_to_cart();
		?>
		<div class="wrap bnrkt-wrap">

			<div class="bnrkt-header">
				<div class="bnrkt-header__brand">
					<span class="bnrkt-header__mark" aria-hidden="true"></span>
					<div class="bnrkt-header__titles">
						<h1 class="bnrkt-header__title"><?php esc_html_e( 'Templates Rocket Buy Now', 'templates-rocket-buy-now' ); ?></h1>
						<p class="bnrkt-header__subtitle"><?php esc_html_e( 'by Templates Rocket', 'templates-rocket-buy-now' ); ?></p>
					</div>
				</div>
				<span class="bnrkt-header__version">
					<?php
					/* translators: %s: plugin version number. */
					printf( esc_html__( 'Version %s', 'templates-rocket-buy-now' ), esc_html( BNRKT_VERSION ) );
					?>
				</span>
			</div>

			<div class="bnrkt-layout">

				<div class="bnrkt-main">
					<form method="post" action="options.php" class="bnrkt-card">
						<?php settings_fields( self::GROUP ); ?>

						<div class="bnrkt-field bnrkt-field--toggle">
							<div class="bnrkt-field__text">
								<label class="bnrkt-field__label" for="bnrkt-enabled"><?php esc_html_e( 'Enable Buy Now button', 'templates-rocket-buy-now' ); ?></label>
								<p class="bnrkt-field__desc"><?php esc_html_e( 'Show the Buy Now button on single product pages.', 'templates-rocket-buy-now' ); ?></p>
							</div>
							<label class="bnrkt-switch">
								<input type="checkbox" id="bnrkt-enabled" name="<?php echo esc_attr( BNRKT_OPTION_KEY ); ?>[enabled]" value="yes" <?php checked( $enabled ); ?> />
								<span class="bnrkt-switch__track" aria-hidden="true"></span>
							</label>
						</div>

						<div class="bnrkt-field">
							<div class="bnrkt-field__text">
								<label class="bnrkt-field__label" for="bnrkt-button-text"><?php esc_html_e( 'Button text', 'templates-rocket-buy-now' ); ?></label>
								<p class="bnrkt-field__desc"><?php esc_html_e( 'The label shown on the button.', 'templates-rocket-buy-now' ); ?></p>
							</div>
							<input type="text" id="bnrkt-button-text" class="regular-text" name="<?php echo esc_attr( BNRKT_OPTION_KEY ); ?>[button_text]" value="<?php echo esc_attr( $button_text ); ?>" placeholder="<?php esc_attr_e( 'Buy Now', 'templates-rocket-buy-now' ); ?>" />
						</div>

						<div class="bnrkt-field">
							<div class="bnrkt-field__text">
								<span class="bnrkt-field__label"><?php esc_html_e( 'Button position', 'templates-rocket-buy-now' ); ?></span>
								<p class="bnrkt-field__desc"><?php esc_html_e( 'Place the button before or after the Add to Cart button.', 'templates-rocket-buy-now' ); ?></p>
							</div>
							<div class="bnrkt-segmented" role="radiogroup" aria-label="<?php esc_attr_e( 'Button position', 'templates-rocket-buy-now' ); ?>">
								<label class="bnrkt-segmented__option">
									<input type="radio" name="<?php echo esc_attr( BNRKT_OPTION_KEY ); ?>[position]" value="before" <?php checked( 'before', $position ); ?> />
									<span><?php esc_html_e( 'Before Add to Cart', 'templates-rocket-buy-now' ); ?></span>
								</label>
								<label class="bnrkt-segmented__option">
									<input type="radio" name="<?php echo esc_attr( BNRKT_OPTION_KEY ); ?>[position]" value="after" <?php checked( 'after', $position ); ?> />
									<span><?php esc_html_e( 'After Add to Cart', 'templates-rocket-buy-now' ); ?></span>
								</label>
							</div>
						</div>

						<div class="bnrkt-field bnrkt-field--toggle">
							<div class="bnrkt-field__text">
								<label class="bnrkt-field__label" for="bnrkt-hide-add-to-cart"><?php esc_html_e( 'Buy Now only (hide Add to Cart)', 'templates-rocket-buy-now' ); ?></label>
								<p class="bnrkt-field__desc"><?php esc_html_e( 'Hide the Add to Cart button on product pages where Buy Now appears, so Buy Now is the only action. Off by default — both buttons show side by side.', 'templates-rocket-buy-now' ); ?></p>
							</div>
							<label class="bnrkt-switch">
								<input type="checkbox" id="bnrkt-hide-add-to-cart" name="<?php echo esc_attr( BNRKT_OPTION_KEY ); ?>[hide_add_to_cart]" value="yes" <?php checked( $hide_add ); ?> />
								<span class="bnrkt-switch__track" aria-hidden="true"></span>
							</label>
						</div>

						<div class="bnrkt-field">
							<div class="bnrkt-field__text">
								<span class="bnrkt-field__label"><?php esc_html_e( 'Button style', 'templates-rocket-buy-now' ); ?></span>
								<p class="bnrkt-field__desc"><?php esc_html_e( 'Match your theme\'s buttons, or pick your own colours.', 'templates-rocket-buy-now' ); ?></p>
							</div>
							<div class="bnrkt-segmented" role="radiogroup" aria-label="<?php esc_attr_e( 'Button style', 'templates-rocket-buy-now' ); ?>">
								<label class="bnrkt-segmented__option">
									<input type="radio" name="<?php echo esc_attr( BNRKT_OPTION_KEY ); ?>[style]" value="theme" <?php checked( 'theme', $style ); ?> />
									<span><?php esc_html_e( 'Theme default', 'templates-rocket-buy-now' ); ?></span>
								</label>
								<label class="bnrkt-segmented__option">
									<input type="radio" name="<?php echo esc_attr( BNRKT_OPTION_KEY ); ?>[style]" value="custom" <?php checked( 'custom', $style ); ?> />
									<span><?php esc_html_e( 'Custom colours', 'templates-rocket-buy-now' ); ?></span>
								</label>
							</div>
						</div>

						<div class="bnrkt-field" id="bnrkt-color-fields" <?php echo 'custom' === $style ? '' : 'style="display:none;"'; ?>>
							<div class="bnrkt-field__text">
								<span class="bnrkt-field__label"><?php esc_html_e( 'Button colours', 'templates-rocket-buy-now' ); ?></span>
								<p class="bnrkt-field__desc"><?php esc_html_e( 'Background and text colour of the Buy Now button.', 'templates-rocket-buy-now' ); ?></p>
							</div>
							<div class="bnrkt-colors">
								<label class="bnrkt-colors__item">
									<input type="color" name="<?php echo esc_attr( BNRKT_OPTION_KEY ); ?>[bg_color]" value="<?php echo esc_attr( $bg_color ); ?>" />
									<span><?php esc_html_e( 'Background', 'templates-rocket-buy-now' ); ?></span>
								</label>
								<label class="bnrkt-colors__item">
									<input type="color" name="<?php echo esc_attr( BNRKT_OPTION_KEY ); ?>[text_color]" value="<?php echo esc_attr( $text_color ); ?>" />
									<span><?php esc_html_e( 'Text', 'templates-rocket-buy-now' ); ?></span>
								</label>
							</div>
						</div>

						<div class="bnrkt-field bnrkt-field--toggle">
							<div class="bnrkt-field__text">
								<label class="bnrkt-field__label" for="bnrkt-empty-cart"><?php esc_html_e( 'Empty cart before direct purchase', 'templates-rocket-buy-now' ); ?></label>
								<p class="bnrkt-field__desc"><?php esc_html_e( 'When on, Buy Now sends only the selected product to checkout and removes any other items from the cart.', 'templates-rocket-buy-now' ); ?></p>
							</div>
							<label class="bnrkt-switch">
								<input type="checkbox" id="bnrkt-empty-cart" name="<?php echo esc_attr( BNRKT_OPTION_KEY ); ?>[empty_cart]" value="yes" <?php checked( $empty_cart ); ?> />
								<span class="bnrkt-switch__track" aria-hidden="true"></span>
							</label>
						</div>

						<?php
						/**
						 * Fires after the core settings fields, inside the form.
						 *
						 * Lets the Pro add-on append its own fields to the same form
						 * (they are saved through the shared sanitiser).
						 *
						 * @since 1.0.0
						 */
						do_action( 'bnrkt_settings_after_fields' );
						?>

						<div class="bnrkt-actions">
							<?php submit_button( __( 'Save changes', 'templates-rocket-buy-now' ), 'primary bnrkt-button-primary', 'submit', false ); ?>
						</div>
					</form>
				</div>

				<div class="bnrkt-sidebar">
					<?php if ( ! bnrkt_is_pro() ) : ?>
						<div class="bnrkt-card bnrkt-promo">
							<h2 class="bnrkt-promo__title"><?php esc_html_e( 'Templates Rocket Buy Now Pro', 'templates-rocket-buy-now' ); ?></h2>
							<p class="bnrkt-promo__lead"><?php esc_html_e( 'A separate add-on with extra features:', 'templates-rocket-buy-now' ); ?></p>
							<ul class="bnrkt-promo__list">
								<li><?php esc_html_e( 'Per-product button text & colours', 'templates-rocket-buy-now' ); ?></li>
								<li><?php esc_html_e( 'Buy Now on shop & category pages', 'templates-rocket-buy-now' ); ?></li>
								<li><?php esc_html_e( 'Catalog-wide direct checkout', 'templates-rocket-buy-now' ); ?></li>
							</ul>
							<a class="bnrkt-promo__cta" href="<?php echo esc_url( 'https://templatesrocket.com/buy-now-rocket' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn more', 'templates-rocket-buy-now' ); ?></a>
						</div>
					<?php endif; ?>

					<?php
					/**
					 * Fires in the settings sidebar.
					 *
					 * @since 1.0.0
					 */
					do_action( 'bnrkt_settings_sidebar' );
					?>
				</div>

			</div>
		</div>
		<?php
	}
}
