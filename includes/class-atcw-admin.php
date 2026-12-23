<?php
/**
 * The admin screen: WooCommerce > Agent Terms Check.
 *
 * @package AgentTermsCheckerForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screen. One page under the WooCommerce menu, three tabs. No notices on other screens, no dashboard widgets.
 */
final class ATCW_Admin {

	const SLUG       = 'atcw-agent-terms-check';
	const CAPABILITY = 'manage_woocommerce';
	const NONCE      = 'atcw_run_check';

	/**
	 * Link to the optional paid sample pack on our website. A plain link: nothing is sent until the owner clicks it.
	 */
	const PACK_URL = 'https://checker.getautopilotdigital.com/?utm_source=wordpress-plugin&utm_medium=woocommerce&utm_campaign=atc-woo#pack';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_notices', array( __CLASS__, 'maybe_missing_woocommerce_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ATCW_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Add the page under WooCommerce.
	 */
	public static function add_menu() {
		$hook = add_submenu_page(
			'woocommerce',
			__( 'Agent Terms Check', 'autopilot-digital-agent-terms-checker' ),
			__( 'Agent Terms Check', 'autopilot-digital-agent-terms-checker' ),
			self::CAPABILITY,
			self::SLUG,
			array( __CLASS__, 'render' )
		);
		if ( $hook ) {
			// Run before any output, so a refused request gets a real 403.
			add_action( 'load-' . $hook, array( __CLASS__, 'handle_post' ) );
		}
	}

	/**
	 * Result of the check the owner just ran, or null.
	 *
	 * @var array|null
	 */
	private static $result = null;

	/**
	 * Whether the Drafts box was ticked on the last run.
	 *
	 * @var bool
	 */
	private static $unpublished = false;

	/**
	 * Run the check when the form was posted. Verifies the nonce and the capability first.
	 */
	public static function handle_post() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return;
		}
		check_admin_referer( self::NONCE );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'autopilot-digital-agent-terms-checker' ), '', array( 'response' => 403 ) );
		}
		if ( ! isset( $_POST['atcw_run'] ) ) {
			return;
		}
		self::$unpublished = isset( $_POST['atcw_unpublished'] ) && '1' === $_POST['atcw_unpublished'];
		$page              = isset( $_POST['atcw_agent_terms_page_id'] ) ? absint( wp_unslash( $_POST['atcw_agent_terms_page_id'] ) ) : 0;
		if ( $page > 0 && 'page' !== get_post_type( $page ) ) {
			$page = 0;
		}
		update_option( ATCW_Collector::OPTION_AGENT_PAGE, $page, false );
		$collected            = ATCW_Collector::collect( self::$unpublished );
		self::$result         = ATCW_Analyzer::analyze( $collected['docs'], $collected['problem'] );
		self::$result['rows'] = $collected['rows'];
	}

	/**
	 * Load the small stylesheet on our page only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'atcw-admin', ATCW_URL . 'assets/admin.css', array(), ATCW_VERSION );
	}

	/**
	 * Say so on the Plugins screen when WooCommerce is not active. The notice goes away by itself once it is.
	 */
	public static function maybe_missing_woocommerce_notice() {
		if ( class_exists( 'WooCommerce' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Agent Terms Checker for WooCommerce needs WooCommerce. Activate WooCommerce (Plugins > Installed Plugins) and the Agent Terms Check page appears under the WooCommerce menu.', 'autopilot-digital-agent-terms-checker' ) . '</p></div>';
	}

	/**
	 * Link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$url = add_query_arg( 'page', self::SLUG, admin_url( 'admin.php' ) );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Run the check', 'autopilot-digital-agent-terms-checker' ) . '</a>' );
		return $links;
	}

	/**
	 * Tabs.
	 *
	 * @return array<string,string>
	 */
	private static function tabs() {
		return array(
			'check'   => __( 'Check my pages', 'autopilot-digital-agent-terms-checker' ),
			'publish' => __( 'How to publish agent terms', 'autopilot-digital-agent-terms-checker' ),
			'about'   => __( 'About and privacy', 'autopilot-digital-agent-terms-checker' ),
		);
	}

	/**
	 * Render the page.
	 */
	public static function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'autopilot-digital-agent-terms-checker' ), '', array( 'response' => 403 ) );
		}
		$tabs = self::tabs();
		$tab  = 'check';
		// Display only: choosing which tab to show changes nothing, so no nonce is needed.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) && isset( $tabs[ sanitize_key( wp_unslash( $_GET['tab'] ) ) ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$tab = sanitize_key( wp_unslash( $_GET['tab'] ) );
		}
		echo '<div class="wrap atcw">';
		echo '<h1>' . esc_html__( 'Agent Terms Check', 'autopilot-digital-agent-terms-checker' ) . '</h1>';
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $key => $label ) {
			$url = add_query_arg(
				array(
					'page' => self::SLUG,
					'tab'  => $key,
				),
				admin_url( 'admin.php' )
			);
			printf(
				'<a href="%1$s" class="nav-tab%2$s">%3$s</a>',
				esc_url( $url ),
				$key === $tab ? ' nav-tab-active' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';
		if ( 'publish' === $tab ) {
			self::render_publish();
		} elseif ( 'about' === $tab ) {
			self::render_about();
		} else {
			self::render_check();
		}
		echo '</div>';
	}

	/**
	 * The one-line honesty note shown on every tab.
	 */
	private static function disclaimer() {
		echo '<p class="atcw-note"><strong>' . esc_html__( 'This tool reads wording. It is not legal advice, and it cannot tell you whether any law applies to you or whether your wording is enough. Have a lawyer licensed where you sell review your terms before you rely on them.', 'autopilot-digital-agent-terms-checker' ) . '</strong> ' . esc_html__( "This plugin doesn't change anything on your store, and it contacts no outside server.", 'autopilot-digital-agent-terms-checker' ) . '</p>';
	}

	/**
	 * The check tab: form, then results when the form was submitted.
	 */
	private static function render_check() {
		$result = self::$result;
		$unpub  = self::$unpublished;

		echo '<p>' . esc_html__( 'Do your store pages say who is responsible when an AI shopping agent places an order, how returns work for it, what limits apply, which agents are welcome, and who to contact in a dispute? This check reads your Terms and conditions, Refund and returns, Shipping and Privacy pages straight from your site and looks for wording on each of those five points. It reads the pages set in WooCommerce > Settings > Advanced > Page setup. In the WooCommerce 11.4 beta (and the upcoming 11.4), the AI shopping screen has a Store policies section with page lists for the store policies that AI assistants share with shoppers; the Terms and conditions, Refund and returns and Privacy choices there use the same settings as Page setup, and this plugin also reads the Shipping, FAQ and Warranty pages chosen there, if any. Menu names may change before 11.4 is released.', 'autopilot-digital-agent-terms-checker' ) . '</p>';
		self::disclaimer();

		echo '<form method="post" action="' . esc_url( add_query_arg( 'page', self::SLUG, admin_url( 'admin.php' ) ) ) . '">';
		wp_nonce_field( self::NONCE );
		echo '<table class="form-table" role="presentation"><tbody>';
		echo '<tr><th scope="row"><label for="atcw_agent_terms_page_id">' . esc_html__( 'Your agent terms page (optional)', 'autopilot-digital-agent-terms-checker' ) . '</label></th><td>';
		wp_dropdown_pages(
			array(
				'name'              => 'atcw_agent_terms_page_id',
				'id'                => 'atcw_agent_terms_page_id',
				'selected'          => (int) get_option( ATCW_Collector::OPTION_AGENT_PAGE ),
				'show_option_none'  => esc_html__( '(none, look for one by name)', 'autopilot-digital-agent-terms-checker' ),
				'option_none_value' => '0',
				'post_status'       => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			)
		);
		echo '<p class="description">' . esc_html__( 'If you already wrote a separate page for AI-agent orders, pick it here. Your choice is saved on this site only.', 'autopilot-digital-agent-terms-checker' ) . '</p></td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Drafts', 'autopilot-digital-agent-terms-checker' ) . '</th><td><label><input type="checkbox" name="atcw_unpublished" value="1"' . checked( $unpub, true, false ) . '> ' . esc_html__( 'Also read pages that are not published yet (drafts, pending, private)', 'autopilot-digital-agent-terms-checker' ) . '</label><p class="description">' . esc_html__( 'Useful for checking your wording before you publish it.', 'autopilot-digital-agent-terms-checker' ) . '</p></td></tr>';
		echo '</tbody></table>';
		echo '<p class="submit"><button type="submit" name="atcw_run" value="1" class="button button-primary">' . esc_html__( 'Check my pages', 'autopilot-digital-agent-terms-checker' ) . '</button></p>';
		echo '</form>';

		if ( $result ) {
			self::render_results( $result );
		}
	}

	/**
	 * Show the five points, the gaps and the pages that were read.
	 *
	 * @param array $result Analyzer result plus rows.
	 */
	private static function render_results( $result ) {
		$labels = array(
			ATCW_Analyzer::PASS         => __( 'PASS', 'autopilot-digital-agent-terms-checker' ),
			ATCW_Analyzer::FAIL         => __( 'FAIL', 'autopilot-digital-agent-terms-checker' ),
			ATCW_Analyzer::INCONCLUSIVE => __( 'INCONCLUSIVE', 'autopilot-digital-agent-terms-checker' ),
		);
		echo '<hr><h2>' . esc_html__( 'Result', 'autopilot-digital-agent-terms-checker' ) . '</h2>';
		echo '<p>' . esc_html__( 'PASS means we found wording about the point. FAIL means we found none. INCONCLUSIVE means we could not tell. There is no score.', 'autopilot-digital-agent-terms-checker' ) . '</p>';
		echo '<ol class="atcw-points">';
		foreach ( $result['points'] as $p ) {
			$class = 'atcw-' . strtolower( $p['status'] );
			echo '<li class="' . esc_attr( $class ) . '"><strong>' . esc_html( $p['title'] ) . '</strong> <span class="atcw-badge ' . esc_attr( $class ) . '">' . esc_html( $labels[ $p['status'] ] ) . '</span><br>' . esc_html( $p['line'] );
			if ( ! empty( $p['evidence'] ) ) {
				echo '<ul class="atcw-evidence">';
				foreach ( $p['evidence'] as $e ) {
					echo '<li>&ldquo;' . esc_html( $e['text'] ) . '&rdquo; <em>(' . esc_html( $e['source'] ) . ')</em></li>';
				}
				echo '</ul>';
			}
			echo '</li>';
		}
		echo '</ol>';

		echo '<h3>' . esc_html__( 'What to look at next', 'autopilot-digital-agent-terms-checker' ) . '</h3><ul class="ul-disc">';
		foreach ( $result['gaps'] as $g ) {
			echo '<li>' . esc_html( $g ) . '</li>';
		}
		echo '</ul>';
		$publish = add_query_arg(
			array(
				'page' => self::SLUG,
				'tab'  => 'publish',
			),
			admin_url( 'admin.php' )
		);
		echo '<p>' . wp_kses(
			sprintf(
				/* translators: %s: link to the how-to tab. */
				__( 'Steps for adding a page and linking it from your footer are on the %s tab.', 'autopilot-digital-agent-terms-checker' ),
				'<a href="' . esc_url( $publish ) . '">' . esc_html__( 'How to publish agent terms', 'autopilot-digital-agent-terms-checker' ) . '</a>'
			),
			array( 'a' => array( 'href' => array() ) )
		) . '</p>';

		echo '<h3>' . esc_html__( 'Pages looked at', 'autopilot-digital-agent-terms-checker' ) . '</h3>';
		$kinds = array(
			'terms'    => __( 'Terms and conditions', 'autopilot-digital-agent-terms-checker' ),
			'refund'   => __( 'Refund and returns', 'autopilot-digital-agent-terms-checker' ),
			'shipping' => __( 'Shipping', 'autopilot-digital-agent-terms-checker' ),
			'privacy'  => __( 'Privacy', 'autopilot-digital-agent-terms-checker' ),
			'faq'      => __( 'FAQ', 'autopilot-digital-agent-terms-checker' ),
			'warranty' => __( 'Warranty', 'autopilot-digital-agent-terms-checker' ),
			'custom'   => __( 'Agent terms or similar', 'autopilot-digital-agent-terms-checker' ),
		);
		if ( empty( $result['rows'] ) ) {
			echo '<p>' . esc_html( $result['problem'] ) . '</p>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Kind', 'autopilot-digital-agent-terms-checker' ) . '</th><th>' . esc_html__( 'Page', 'autopilot-digital-agent-terms-checker' ) . '</th><th>' . esc_html__( 'Status', 'autopilot-digital-agent-terms-checker' ) . '</th><th>' . esc_html__( 'Read?', 'autopilot-digital-agent-terms-checker' ) . '</th></tr></thead><tbody>';
			foreach ( $result['rows'] as $row ) {
				$edit = get_edit_post_link( $row['id'] );
				echo '<tr><td>' . esc_html( isset( $kinds[ $row['kind'] ] ) ? $kinds[ $row['kind'] ] : $row['kind'] ) . '</td><td>';
				echo $edit ? '<a href="' . esc_url( $edit ) . '">' . esc_html( $row['title'] ) . '</a>' : esc_html( $row['title'] );
				echo '</td><td>' . esc_html( $row['status'] ) . '</td><td>' . ( $row['read'] ? esc_html__( 'Yes', 'autopilot-digital-agent-terms-checker' ) : esc_html__( 'No', 'autopilot-digital-agent-terms-checker' ) . ': ' . esc_html( $row['reason'] ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '<p class="atcw-note">' . esc_html__( 'Optional: if you want wording to start from, the About tab explains the separate sample pack. The check above is complete without it.', 'autopilot-digital-agent-terms-checker' ) . '</p>';
	}

	/**
	 * Steps for WooCommerce (written here, so nothing is locked).
	 */
	private static function render_publish() {
		self::disclaimer();
		echo '<h2>' . esc_html__( 'Make the terms pages that WooCommerce links ready for AI shopping agents', 'autopilot-digital-agent-terms-checker' ) . '</h2>';
		echo '<p>' . esc_html__( 'WooCommerce can point shoppers and AI shopping agents to your store policy pages, such as your Terms and conditions page. This plugin checks what those pages say about agent purchases. The steps below add a separate page for orders placed by AI shopping agents and link it from your terms.', 'autopilot-digital-agent-terms-checker' ) . '</p>';
		echo '<p>' . esc_html__( 'These steps change your site by hand, one at a time. Nothing here is done for you.', 'autopilot-digital-agent-terms-checker' ) . '</p><ol>';
		$steps = array(
			__( 'In your WordPress menu, go to Pages > Add New Page.', 'autopilot-digital-agent-terms-checker' ),
			__( 'Title it "Orders placed by AI shopping agents".', 'autopilot-digital-agent-terms-checker' ),
			__( 'Write a short section for each of the five points: who is responsible when an agent gets an order wrong; how returns and refunds work for agent orders; any spend, quantity or human-approval limit; which agents are welcome and how they should identify themselves (or that you do not accept agent orders); and a version date plus an e-mail address or form for disputes.', 'autopilot-digital-agent-terms-checker' ),
			__( 'Use the words "AI agent" or "AI shopping agent" in the page title and in each section heading. The check looks for that wording to know a sentence is about agent orders.', 'autopilot-digital-agent-terms-checker' ),
			__( 'Click Publish.', 'autopilot-digital-agent-terms-checker' ),
			__( 'Link the page from your footer: Appearance > Editor > Navigation or Patterns > Footer (block themes), or Appearance > Menus (classic themes).', 'autopilot-digital-agent-terms-checker' ),
			__( 'Add one sentence to your Terms and conditions page that points to the new page. To find which page is your Terms and conditions page, go to WooCommerce > Settings > Advanced > Page setup.', 'autopilot-digital-agent-terms-checker' ),
			__( 'Come back to the Check my pages tab and run the check again.', 'autopilot-digital-agent-terms-checker' ),
		);
		foreach ( $steps as $s ) {
			echo '<li>' . esc_html( $s ) . '</li>';
		}
		echo '</ol>';
	}

	/**
	 * About, privacy and the optional paid pack.
	 */
	private static function render_about() {
		self::disclaimer();
		echo '<h2>' . esc_html__( 'What this plugin does', 'autopilot-digital-agent-terms-checker' ) . '</h2>';
		echo '<p>' . esc_html__( 'It helps you make the terms pages that WooCommerce links ready for AI shopping agents: it shows which of five points about agent purchases your store policy pages already mention, and which they do not.', 'autopilot-digital-agent-terms-checker' ) . '</p>';
		echo '<p>' . esc_html__( 'It reads the policy pages of your own store from your WordPress database and looks for wording on five points about orders placed by AI shopping agents. The check is the same five-point check as the free web version at checker.getautopilotdigital.com, written to run inside WordPress. Because it reads your pages directly, it works on a store that is still in maintenance mode, on a staging copy, behind a password, or on pages that are still drafts, which a web check cannot see.', 'autopilot-digital-agent-terms-checker' ) . '</p>';
		echo '<h2>' . esc_html__( 'Privacy', 'autopilot-digital-agent-terms-checker' ) . '</h2><ul class="ul-disc">';
		$privacy = array(
			__( 'The plugin makes no requests to any outside server. Your page text never leaves your site.', 'autopilot-digital-agent-terms-checker' ),
			__( 'It sets no cookies, adds no tracking, and shows nothing on your public pages.', 'autopilot-digital-agent-terms-checker' ),
			__( 'It saves one setting on your site: the agent terms page you pick, if any. Deleting the plugin removes it.', 'autopilot-digital-agent-terms-checker' ),
			__( 'The links on this tab open our website only if you click them.', 'autopilot-digital-agent-terms-checker' ),
		);
		foreach ( $privacy as $s ) {
			echo '<li>' . esc_html( $s ) . '</li>';
		}
		echo '</ul>';
		echo '<h2>' . esc_html__( 'Optional: the sample pack (separate, paid)', 'autopilot-digital-agent-terms-checker' ) . '</h2>';
		echo '<p>' . esc_html__( 'Autopilot Digital LLC also sells a sample pack on its own website. It is a separate product, not part of this plugin, and nothing in this plugin is locked behind it. The pack is plain-English wording to adapt, one sample clause for each of the five points, with a short form for your store name and dispute contact. Its wording is written for any store, and it includes step-by-step instructions for both Shopify and WooCommerce. One paragraph is about a Shopify chargeback record. The WooCommerce steps are on the How to publish tab of this plugin, free. The pack is one-time, currently $29, and checkout is currently open to buyers in the United States only. See the pack page for its refund terms.', 'autopilot-digital-agent-terms-checker' ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( self::PACK_URL ) . '" rel="noopener noreferrer">' . esc_html__( 'See the sample pack (opens our website)', 'autopilot-digital-agent-terms-checker' ) . '</a></p>';
	}
}
