<?php
/**
 * Admin: settings screen under the WooCommerce menu.
 *
 * Uses the WordPress Settings API for storage (so options.php handles the nonce,
 * capability check and the registered sanitiser) and renders with the native
 * WordPress admin markup (.wrap / form-table / core controls) so the screen
 * inherits WordPress's own styling and stays consistent as it evolves.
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
		$option       = BNRKT_OPTION_KEY;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Templates Rocket Buy Now', 'templates-rocket-buy-now' ); ?></h1>

			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>

				<table class="form-table" role="presentation">
					<tbody>

						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Buy Now button', 'templates-rocket-buy-now' ); ?></th>
							<td>
								<label for="bnrkt-enabled">
									<input type="checkbox" id="bnrkt-enabled" name="<?php echo esc_attr( $option ); ?>[enabled]" value="yes" <?php checked( $enabled ); ?> />
									<?php esc_html_e( 'Show the Buy Now button on single product pages.', 'templates-rocket-buy-now' ); ?>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><label for="bnrkt-button-text"><?php esc_html_e( 'Button text', 'templates-rocket-buy-now' ); ?></label></th>
							<td>
								<input type="text" id="bnrkt-button-text" class="regular-text" name="<?php echo esc_attr( $option ); ?>[button_text]" value="<?php echo esc_attr( $button_text ); ?>" placeholder="<?php esc_attr_e( 'Buy Now', 'templates-rocket-buy-now' ); ?>" />
								<p class="description"><?php esc_html_e( 'The label shown on the button.', 'templates-rocket-buy-now' ); ?></p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Button position', 'templates-rocket-buy-now' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><span><?php esc_html_e( 'Button position', 'templates-rocket-buy-now' ); ?></span></legend>
									<label>
										<input type="radio" name="<?php echo esc_attr( $option ); ?>[position]" value="before" <?php checked( 'before', $position ); ?> />
										<?php esc_html_e( 'Before Add to Cart', 'templates-rocket-buy-now' ); ?>
									</label><br />
									<label>
										<input type="radio" name="<?php echo esc_attr( $option ); ?>[position]" value="after" <?php checked( 'after', $position ); ?> />
										<?php esc_html_e( 'After Add to Cart', 'templates-rocket-buy-now' ); ?>
									</label>
									<p class="description"><?php esc_html_e( 'Place the button before or after the Add to Cart button.', 'templates-rocket-buy-now' ); ?></p>
								</fieldset>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Buy Now only (hide Add to Cart)', 'templates-rocket-buy-now' ); ?></th>
							<td>
								<label for="bnrkt-hide-add-to-cart">
									<input type="checkbox" id="bnrkt-hide-add-to-cart" name="<?php echo esc_attr( $option ); ?>[hide_add_to_cart]" value="yes" <?php checked( $hide_add ); ?> />
									<?php esc_html_e( 'Hide the Add to Cart button on product pages where Buy Now appears, so Buy Now is the only action. Off by default — both buttons show side by side.', 'templates-rocket-buy-now' ); ?>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Button style', 'templates-rocket-buy-now' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><span><?php esc_html_e( 'Button style', 'templates-rocket-buy-now' ); ?></span></legend>
									<label>
										<input type="radio" name="<?php echo esc_attr( $option ); ?>[style]" value="theme" <?php checked( 'theme', $style ); ?> />
										<?php esc_html_e( 'Theme default', 'templates-rocket-buy-now' ); ?>
									</label><br />
									<label>
										<input type="radio" name="<?php echo esc_attr( $option ); ?>[style]" value="custom" <?php checked( 'custom', $style ); ?> />
										<?php esc_html_e( 'Custom colours', 'templates-rocket-buy-now' ); ?>
									</label>
									<p class="description"><?php esc_html_e( 'Match your theme\'s buttons, or pick your own colours.', 'templates-rocket-buy-now' ); ?></p>
								</fieldset>
							</td>
						</tr>

						<tr id="bnrkt-color-fields" <?php echo 'custom' === $style ? '' : 'style="display:none;"'; ?>>
							<th scope="row"><?php esc_html_e( 'Button colours', 'templates-rocket-buy-now' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><span><?php esc_html_e( 'Button colours', 'templates-rocket-buy-now' ); ?></span></legend>
									<label for="bnrkt-bg-color">
										<input type="color" id="bnrkt-bg-color" name="<?php echo esc_attr( $option ); ?>[bg_color]" value="<?php echo esc_attr( $bg_color ); ?>" />
										<?php esc_html_e( 'Background', 'templates-rocket-buy-now' ); ?>
									</label>
									&nbsp;&nbsp;
									<label for="bnrkt-text-color">
										<input type="color" id="bnrkt-text-color" name="<?php echo esc_attr( $option ); ?>[text_color]" value="<?php echo esc_attr( $text_color ); ?>" />
										<?php esc_html_e( 'Text', 'templates-rocket-buy-now' ); ?>
									</label>
									<p class="description"><?php esc_html_e( 'Background and text colour of the Buy Now button.', 'templates-rocket-buy-now' ); ?></p>
								</fieldset>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Empty cart before direct purchase', 'templates-rocket-buy-now' ); ?></th>
							<td>
								<label for="bnrkt-empty-cart">
									<input type="checkbox" id="bnrkt-empty-cart" name="<?php echo esc_attr( $option ); ?>[empty_cart]" value="yes" <?php checked( $empty_cart ); ?> />
									<?php esc_html_e( 'When on, Buy Now sends only the selected product to checkout and removes any other items from the cart.', 'templates-rocket-buy-now' ); ?>
								</label>
							</td>
						</tr>

					</tbody>
				</table>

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

				<?php submit_button(); ?>
			</form>

			<?php if ( ! bnrkt_is_pro() ) : ?>
				<div class="card bnrkt-pro-card" style="border:1px solid #c3c4c7;max-width:none">
					<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;border-bottom:1px solid #f0f0f1;padding-bottom:12px;margin-bottom:14px">
						<h2 class="title" style="margin:0;display:flex;align-items:center;gap:6px"><span class="dashicons dashicons-star-filled" style="color:#2271b1"></span> <?php esc_html_e( 'Templates Rocket Buy Now Pro', 'templates-rocket-buy-now' ); ?></h2>
						<a class="button button-primary" href="<?php echo esc_url( 'https://templatesrocket.com/buy-now-rocket' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See Buy Now Pro', 'templates-rocket-buy-now' ); ?> &rarr;</a>
					</div>
					<p class="description" style="margin:0 0 12px;font-size:13px"><?php esc_html_e( 'Sell faster across your whole store. These features are part of Buy Now Pro:', 'templates-rocket-buy-now' ); ?></p>
					<ul style="margin:0;padding:0;list-style:none">
					<?php
					$bnrkt_pro_features = array(
						array( 'dashicons-store',            __( 'Buy Now on shop & category pages', 'templates-rocket-buy-now' ), __( 'Put the Buy Now button across your whole catalog, not just product pages.', 'templates-rocket-buy-now' ) ),
						array( 'dashicons-admin-appearance', __( 'Per-product button text & colours', 'templates-rocket-buy-now' ), __( 'Tailor the button label and colours for each individual product.', 'templates-rocket-buy-now' ) ),
						array( 'dashicons-cart',             __( 'Catalog-wide direct checkout', 'templates-rocket-buy-now' ),     __( 'Skip the cart for every add-to-cart across the entire store.', 'templates-rocket-buy-now' ) ),
					);
					foreach ( $bnrkt_pro_features as $bnrkt_f ) {
						echo '<li style="display:flex;gap:12px;align-items:flex-start;padding:11px 0;border-top:1px solid #f6f7f7">';
						echo '<span class="dashicons ' . esc_attr( $bnrkt_f[0] ) . '" style="color:#2271b1;flex:none;margin-top:1px"></span>';
						echo '<div style="flex:1"><strong>' . esc_html( $bnrkt_f[1] ) . '</strong> <span style="background:#2271b1;color:#fff;border-radius:3px;padding:1px 7px;font-size:10px;font-weight:700;letter-spacing:.03em;vertical-align:1px">PRO</span><br><span class="description" style="font-size:12px">' . esc_html( $bnrkt_f[2] ) . '</span></div>';
						echo '<span class="dashicons dashicons-lock" style="color:#c3c4c7;flex:none;margin-top:1px"></span>';
						echo '</li>';
					}
					?>
					</ul>
					<p style="margin:13px 0 0;color:#646970;font-size:12px"><?php esc_html_e( 'Auto-updates and premium support included.', 'templates-rocket-buy-now' ); ?></p>
				</div>
			<?php endif; ?>

			<?php
			/**
			 * Fires after the settings form, where the Pro add-on can inject its
			 * own panels (for example a licence card).
			 *
			 * @since 1.0.0
			 */
			do_action( 'bnrkt_settings_sidebar' );
			?>
		</div>
		<?php
	}
}
