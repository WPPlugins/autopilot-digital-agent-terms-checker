<?php
/**
 * Finds the store's own policy pages in the WordPress database and turns them into text for the check.
 * Nothing is fetched over the network: the pages are read from this site.
 *
 * @package AgentTermsCheckerForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collects policy pages from this site.
 */
final class ATCW_Collector {

	/**
	 * Option that remembers the page the owner picked as their agent terms page.
	 */
	const OPTION_AGENT_PAGE = 'atcw_agent_terms_page_id';

	/**
	 * Read the policy pages.
	 *
	 * @param bool $include_unpublished Also read drafts, pending and private pages.
	 * @return array{docs:array,rows:array,problem:string}
	 */
	public static function collect( $include_unpublished = false ) {
		$wanted = array(); // Page id => kind. First kind wins.

		$terms_id = function_exists( 'wc_terms_and_conditions_page_id' ) ? (int) wc_terms_and_conditions_page_id() : 0;
		if ( $terms_id > 0 ) {
			$wanted[ $terms_id ] = 'terms';
		}
		$refund_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'refund_returns' ) : 0;
		if ( $refund_id > 0 && ! isset( $wanted[ $refund_id ] ) ) {
			$wanted[ $refund_id ] = 'refund';
		}
		$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( $privacy_id > 0 && ! isset( $wanted[ $privacy_id ] ) ) {
			$wanted[ $privacy_id ] = 'privacy';
		}
		// WooCommerce 11.4 beta "Store policies" (AI shopping) also lets the store pick shipping, FAQ and warranty pages.
		// These options do not exist on older WooCommerce; then get_option() returns false and nothing changes.
		$policy_options = array(
			'woocommerce_shipping_policy_page_id' => 'shipping',
			'woocommerce_faq_page_id'             => 'faq',
			'woocommerce_warranty_page_id'        => 'warranty',
		);
		foreach ( $policy_options as $option => $kind ) {
			$pid = (int) get_option( $option );
			if ( $pid > 0 && ! isset( $wanted[ $pid ] ) ) {
				$wanted[ $pid ] = $kind;
				if ( 'shipping' === $kind ) {
					$have_shipping_option = true;
				}
			}
		}
		$chosen_id = (int) get_option( self::OPTION_AGENT_PAGE );
		if ( $chosen_id > 0 && ! isset( $wanted[ $chosen_id ] ) ) {
			$wanted[ $chosen_id ] = 'custom';
		}

		// Look through the first 100 pages (by title) for a shipping page and for pages that are about AI agents.
		// Published pages are preferred. Unpublished ones are listed too, so the owner learns they exist.
		$pages         = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		$have_shipping = ! empty( $have_shipping_option );
		$custom_count  = 0;
		foreach ( array( true, false ) as $published_pass ) {
			foreach ( $pages as $p ) {
				$id = (int) $p->ID;
				if ( ( 'publish' === $p->post_status ) !== $published_pass || isset( $wanted[ $id ] ) ) {
					continue;
				}
				$label = $p->post_title . ' ' . str_replace( '-', ' ', $p->post_name );
				if ( ! $have_shipping && 1 === preg_match( '/\b(?:shipping|delivery)\b/i', $label ) ) {
					$wanted[ $id ] = 'shipping';
					$have_shipping = true;
				} elseif ( $custom_count < 3 && 1 === preg_match( '/\b(?:agents?|agentic|ai|artificial intelligence|automated|assistants?)\b/i', $label ) ) {
					$wanted[ $id ] = 'custom';
					++$custom_count;
				}
			}
		}

		$docs = array();
		$rows = array();
		foreach ( $wanted as $id => $kind ) {
			$post = get_post( $id );
			if ( ! $post || 'page' !== $post->post_type ) {
				continue;
			}
			$title = '' !== trim( $post->post_title ) ? $post->post_title : __( '(no title)', 'autopilot-digital-agent-terms-checker' );
			$row   = array(
				'id'     => (int) $id,
				'kind'   => $kind,
				'title'  => $title,
				'status' => $post->post_status,
				'read'   => false,
				'reason' => '',
				'url'    => get_permalink( $post ),
			);
			if ( 'publish' !== $post->post_status && ! $include_unpublished ) {
				$row['reason'] = __( 'Not published, so shoppers and agents cannot see it. Tick the box to read it anyway.', 'autopilot-digital-agent-terms-checker' );
			} elseif ( '' !== $post->post_password ) {
				$row['reason'] = __( 'Password protected, so it was not read.', 'autopilot-digital-agent-terms-checker' );
			} else {
				$text = ATCW_Text::html_to_text( strip_shortcodes( (string) $post->post_content ) );
				if ( '' === $text ) {
					$row['reason'] = __( 'The page has no text in its main content area. (Text kept by some page builders in separate fields is not read.)', 'autopilot-digital-agent-terms-checker' );
				} else {
					$row['read'] = true;
					$docs[]      = array(
						'key'  => $title,
						'kind' => $kind,
						'url'  => (string) $row['url'],
						'text' => $text,
					);
				}
			}
			$rows[] = $row;
		}

		$problem = '';
		if ( ! $docs ) {
			$problem = $rows
				? __( 'None of your policy pages could be read (see the list below).', 'autopilot-digital-agent-terms-checker' )
				: __( 'We could not find a Terms and conditions, Refund and returns, Shipping or Privacy page on this site. Set them in WooCommerce > Settings > Advanced > Page setup.', 'autopilot-digital-agent-terms-checker' );
		}
		return array(
			'docs'    => $docs,
			'rows'    => $rows,
			'problem' => $problem,
		);
	}
}
