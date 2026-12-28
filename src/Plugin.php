<?php
/**
 * @package Daan\EDD\BetterAccount
 * @author  Daan van den Bergh
 * @url https://daan.dev
 * @license MIT
 */

namespace Daan\EDD\BetterAccount;

class Plugin {
	private $text_domain = 'edd-better-account';

	/**
	 * @var Tabs
	 */
	private $tabs;

	/**
	 * @var OtherAccounts
	 */
	private $other_accounts;

	/**
	 * @var Login
	 */
	private $login;

	/**
	 * @var \WP_Post|null The current tab, if the tabs are shown on this page.
	 */
	private $current;

	/**
	 * @var bool Whether the tabs were already added to the content.
	 */
	private $rendered = false;

	/**
	 * Build class.
	 */
	public function __construct() {
		$this->tabs           = new Tabs();
		$this->other_accounts = new OtherAccounts( $this->tabs );
		$this->login          = new Login( $this->tabs );

		new ExpiredDownload();
		new InvoiceVatNumber();

		$this->init();
	}

	/**
	 * Action & Filter hooks.
	 *
	 * @return void
	 */
	private function init() {
		add_action( 'after_setup_theme', [ $this, 'register_menu_location' ] );
		add_action( 'wp', [ $this, 'set_current_tab' ] );
		add_action( 'template_redirect', [ $this, 'maybe_redirect_to_login' ] );
		add_filter( 'edd_login_redirect', [ $this, 'redirect_after_login' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		add_filter( 'body_class', [ $this, 'add_body_class' ] );

		// After blocks (9) and shortcodes (11) are rendered.
		add_filter( 'the_content', [ $this, 'add_tabs' ], 99 );

		// After EDD Recurring's Update Payment Method page template (10).
		add_filter( 'template_include', [ $this, 'maybe_replace_update_page_template' ], 20 );
	}

	/**
	 * @return void
	 */
	public function register_menu_location() {
		register_nav_menu( Tabs::LOCATION, __( 'Account Tabs', $this->text_domain ) );
	}

	/**
	 * Tabs are shown to logged in customers, on pages in the menu (and their subpages) and on EDD Recurring's Update
	 * Payment Method page.
	 *
	 * @return void
	 */
	public function set_current_tab() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		if ( $this->is_update_page() ) {
			$this->current = $this->tabs->get_subscriptions_tab();

			return;
		}

		if ( is_page() ) {
			$this->current = $this->tabs->get_tab_for_page( get_queried_object_id() );
		}
	}

	/**
	 * The account pages (e.g. Orders or License Keys) show nothing to logged out visitors, so send them to the login page,
	 * and back to this page after logging in.
	 *
	 * @return void
	 */
	public function maybe_redirect_to_login() {
		if ( is_user_logged_in() || ! is_page() ) {
			return;
		}

		$page_id = get_queried_object_id();

		if ( ! $this->tabs->get_tab_for_page( $page_id ) || $this->shows_account_deleted( $page_id ) ) {
			return;
		}

		$login_url = $this->tabs->get_login_url();

		// The login page itself, e.g. the profile page.
		if ( url_to_postid( $login_url ) === $page_id ) {
			return;
		}

		/**
		 * Whether to send logged out visitors on this account page to the login page.
		 *
		 * @param bool $redirect
		 * @param int  $page_id
		 */
		if ( ! apply_filters( 'edd_better_account_redirect_to_login', true, $page_id ) ) {
			return;
		}

		// With the query string, e.g. ?action=manage_licenses&payment_id=123 on the License Keys page.
		$current_url = set_url_scheme( 'http://' . wp_unslash( $_SERVER['HTTP_HOST'] ) . wp_unslash( $_SERVER['REQUEST_URI'] ) );

		wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( $current_url ), $login_url ) );

		exit;
	}

	/**
	 * EDD's login block and wp-login.php already send customers to the redirect_to URL after logging in, but EDD's login
	 * form (e.g. on the profile page) sends them back to the login page.
	 *
	 * EDD redirects to this filter's result without checking it, so only URLs on this site are returned.
	 *
	 * @param string $url
	 *
	 * @return string
	 */
	public function redirect_after_login( $url ) {
		$fallback = wp_validate_redirect( $url, home_url() );

		if ( empty( $_GET['redirect_to'] ) || ! is_string( $_GET['redirect_to'] ) ) {
			return $fallback;
		}

		return wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), $fallback );
	}

	/**
	 * @return void
	 */
	public function enqueue_scripts() {
		$is_login_page = $this->login->is_login_page();

		if ( ! $this->current && ! $is_login_page ) {
			return;
		}

		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		wp_enqueue_style(
			'edd-better-account',
			EDD_BETTER_ACCOUNT_PLUGIN_URL . "assets/css/better-account$suffix.css",
			[],
			filemtime( EDD_BETTER_ACCOUNT_PLUGIN_DIR . "assets/css/better-account$suffix.css" )
		);

		if ( $is_login_page ) {
			return;
		}

		wp_enqueue_script(
			'edd-better-account',
			EDD_BETTER_ACCOUNT_PLUGIN_URL . "assets/js/better-account$suffix.js",
			[],
			filemtime( EDD_BETTER_ACCOUNT_PLUGIN_DIR . "assets/js/better-account$suffix.js" ),
			true
		);

		wp_localize_script(
			'edd-better-account',
			'ebaL10n',
			[
				'copy'   => __( 'Copy license key', $this->text_domain ),
				'copied' => __( 'Copied!', $this->text_domain ),
				'failed' => __( 'Couldn\'t copy, press Ctrl+C (or Cmd+C) to copy it.', $this->text_domain ),
			]
		);
	}

	/**
	 * @param array $classes
	 *
	 * @return array
	 */
	public function add_body_class( $classes ) {
		if ( $this->current ) {
			$classes[] = 'has-account-tabs';
		}

		if ( $this->login->is_login_page() ) {
			$classes[] = 'has-account-login';
		}

		return $classes;
	}

	/**
	 * Puts the tabs next to the page's content, or the login form on a card for logged out visitors.
	 *
	 * @param string $content
	 *
	 * @return string
	 */
	public function add_tabs( $content ) {
		$is_login_page = $this->login->is_login_page();

		if ( ( ! $this->current && ! $is_login_page ) || $this->rendered || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
			return $content;
		}

		$this->rendered = true;

		return $is_login_page ? $this->login->wrap( $content ) : $this->wrap( $content );
	}

	/**
	 * EDD Recurring's Update Payment Method page doesn't use the_content, so it gets its own template with the tabs.
	 *
	 * @param string $template
	 *
	 * @return string
	 */
	public function maybe_replace_update_page_template( $template ) {
		if ( ! $this->current || ! $this->is_update_page() || basename( $template ) !== 'subscription-update-default.php' ) {
			return $template;
		}

		return EDD_BETTER_ACCOUNT_PLUGIN_DIR . 'templates/subscription-update.php';
	}

	/**
	 * The tabs, and the content with a notice about the customer's other accounts above it.
	 *
	 * @param string $content
	 *
	 * @return string
	 */
	public function wrap( $content ) {
		return '<div class="eba">' . $this->tabs->render( $this->current ) . '<div class="eba__content">' . $this->other_accounts->get_notice() . $content . '</div></div>';
	}

	/**
	 * After deleting their account (Delete Account for Easy Digital Downloads), the visitor is logged out and returns to the
	 * page to see it was deleted.
	 *
	 * @param int $page_id
	 *
	 * @return bool
	 */
	private function shows_account_deleted( $page_id ) {
		return isset( $_GET[ 'account-deleted' ] ) && has_block( 'edd-delete-account/delete-account', $page_id );
	}

	/**
	 * @see \EDD\Recurring\Subscriptions\Update\Page::add_custom_rewrite_rule()
	 *
	 * @return bool
	 */
	private function is_update_page() {
		return get_query_var( 'edd_recurring_update' ) && get_query_var( 'pagename' ) === 'subscription-update';
	}
}
