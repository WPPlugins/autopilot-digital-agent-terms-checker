<?php
/**
 * The five-point check. A PHP port of the Agent Terms Checker core evaluator (packages/core/src/analyze.js).
 *
 * @package AgentTermsCheckerForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads page text and reports PASS, FAIL or INCONCLUSIVE for five points. No WordPress functions, no network.
 */
final class ATCW_Analyzer {

	const PASS         = 'PASS';
	const FAIL         = 'FAIL';
	const INCONCLUSIVE = 'INCONCLUSIVE';

	/**
	 * Same phrasing as a sentence that defines the bare word "agent".
	 */
	const DEFINES_AGENT = '/\((?:an?|the)\s+["\x{201c}]agents?["\x{201d}]\)|["\x{201c}]agents?["\x{201d}]\s+(?:means|refers)/iu';

	/**
	 * A contact route that is not an e-mail address.
	 */
	const CONTACT_ROUTE = '~\+?\(?\d{3}\)?[\s.-]?\d{3}[\s.-]?\d{4}|\/pages\/[a-z-]*contact|https?:\/\/\S*contact\S*|\bcontact (?:form|page)\b|\b(?:contact|reach|email|write to) us (?:at|via|through|by|on)\b~iu';

	/**
	 * The five points.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function points() {
		return array(
			array(
				'id'    => 'liability',
				'n'     => 1,
				'title' => 'Who is responsible when an AI agent gets an order wrong',
				'short' => 'Agent-error liability',
			),
			array(
				'id'    => 'returns',
				'n'     => 2,
				'title' => 'Returns and refunds on orders placed by AI agents',
				'short' => 'Returns on agent orders',
			),
			array(
				'id'    => 'caps',
				'n'     => 3,
				'title' => 'Spend, quantity or human-approval limits for AI agents',
				'short' => 'Approval and spend caps',
			),
			array(
				'id'    => 'permitted',
				'n'     => 4,
				'title' => 'Which AI agents are allowed, and how they identify themselves',
				'short' => 'Permitted agents',
			),
			array(
				'id'    => 'versioncontact',
				'n'     => 5,
				'title' => 'A version date and a contact for disputes on the agent terms',
				'short' => 'Version date and dispute contact',
			),
		);
	}

	/**
	 * Whether a line is a heading (same rule as the web checker).
	 *
	 * @param string $raw One line.
	 * @return bool
	 */
	private static function is_heading_line( $raw ) {
		if ( preg_match( '/^#{1,6}\s/', $raw ) ) {
			return true;
		}
		if ( preg_match( '/^[-*]\s/', $raw ) ) {
			return false;
		}
		if ( mb_strlen( $raw, 'UTF-8' ) > 90 ) {
			return false;
		}
		if ( preg_match( '/[.!?]$/', $raw ) ) {
			return false;
		}
		if ( preg_match( '/:\s*\S/', $raw ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Break text into sentence units, each flagged "agent context" when it is about AI agents.
	 *
	 * @param string $text Normalised page text.
	 * @return array<int,array{text:string,agent:bool,heading:bool}>
	 */
	public static function units_from_text( $text ) {
		$units         = array();
		$in_section    = false;
		$defines_agent = ( 1 === preg_match( self::DEFINES_AGENT, $text ) ) && ( 1 === preg_match( ATCW_Rules::AGENT, $text ) );
		$mentions      = static function ( $s ) use ( $defines_agent ) {
			return 1 === preg_match( ATCW_Rules::AGENT, $s ) || ( $defines_agent && 1 === preg_match( '/\bagents?\b/iu', $s ) );
		};
		foreach ( explode( "\n", $text ) as $raw ) {
			$line = preg_replace( '/^#{1,6}\s+/', '', $raw );
			$line = preg_replace( '/^[-*]\s+/', '', $line );
			$has  = $mentions( $line );
			if ( self::is_heading_line( $raw ) ) {
				$in_section = $has;
				if ( $has ) {
					$units[] = array(
						'text'    => $line,
						'agent'   => true,
						'heading' => true,
					);
				}
				continue;
			}
			if ( preg_match( '/:\s*$/', $line ) && $has ) {
				$in_section = true;
				$units[]    = array(
					'text'    => $line,
					'agent'   => true,
					'heading' => true,
				);
				continue;
			}
			foreach ( ATCW_Text::split_sentences( $line ) as $s ) {
				$units[] = array(
					'text'    => $s,
					'agent'   => $in_section || $mentions( $s ),
					'heading' => false,
				);
			}
		}
		return $units;
	}

	/**
	 * Analyse one page.
	 *
	 * @param array<string,string> $doc Keys: key, url, kind, text.
	 * @return array<string,mixed>
	 */
	public static function analyze_document( $doc ) {
		$units       = self::units_from_text( $doc['text'] );
		$hits        = array(
			'liability' => array(),
			'returns'   => array(),
			'caps'      => array(),
			'permitted' => array(),
		);
		$agent_units = array_values(
			array_filter(
				$units,
				static function ( $u ) {
					return $u['agent'];
				}
			)
		);
		$topics      = array(
			'liability' => ATCW_Rules::TOPIC_LIABILITY,
			'returns'   => ATCW_Rules::TOPIC_RETURNS,
			'caps'      => ATCW_Rules::TOPIC_CAPS,
			'permitted' => ATCW_Rules::TOPIC_PERMITTED,
		);
		foreach ( $agent_units as $u ) {
			if ( $u['heading'] ) {
				continue;
			}
			foreach ( $topics as $id => $re ) {
				if ( count( $hits[ $id ] ) < 3 && 1 === preg_match( $re, $u['text'] ) ) {
					$hits[ $id ][] = array(
						'text'   => ATCW_Text::clip( $u['text'] ),
						'source' => $doc['key'],
						'url'    => $doc['url'],
					);
				}
			}
		}
		$agent_text = implode( "\n", array_column( $agent_units, 'text' ) );
		$agent_text = (string) preg_replace( '/\[[^\]\n]*\](?!\()/u', ' ', $agent_text );
		$date       = 1 === preg_match( ATCW_Rules::DATE, $agent_text, $dm ) ? ATCW_Text::clip( $dm[0], 80 ) : null;
		$email      = 1 === preg_match( ATCW_Rules::EMAIL, $agent_text, $em ) ? $em[0] : null;
		$route      = 1 === preg_match( self::CONTACT_ROUTE, $agent_text );
		return array(
			'key'       => $doc['key'],
			'url'       => $doc['url'],
			'kind'      => $doc['kind'],
			'any_agent' => count( $agent_units ) > 0,
			'hits'      => $hits,
			'date'      => $date,
			'email'     => $email,
			'contact'   => ( null !== $email || $route ),
		);
	}

	/**
	 * Plain-language lines for a point that did not pass.
	 *
	 * @return array<string,string>
	 */
	public static function fail_lines() {
		return array(
			'liability'      => 'Fail. We did not find a statement about who is responsible when an agent makes a wrong order.',
			'returns'        => 'Fail. Your refund policy does not say whether it applies to orders placed by an agent.',
			'caps'           => 'Fail. We did not find a spend limit, quantity limit, or human-approval rule for agent orders.',
			'permitted'      => 'Fail. We did not find a rule about which agents may place an order or how they should identify themselves.',
			'versioncontact' => 'Fail. We did not find a version or effective date for agent-order terms, or a contact for disputes about them.',
		);
	}

	/**
	 * Lines for a point that passed.
	 *
	 * @param string $id     Point id.
	 * @param string $source Page name.
	 * @return string
	 */
	public static function pass_line( $id, $source ) {
		$lines = array(
			'liability'      => 'Pass. %s states who is responsible when an agent makes a wrong order.',
			'returns'        => 'Pass. %s says how returns and refunds work for agent-placed orders.',
			'caps'           => 'Pass. %s states a spend, quantity or human-confirmation rule for agent orders.',
			'permitted'      => 'Pass. %s states which agents may place an order, or how they should identify themselves, or that agent orders are not accepted.',
			'versioncontact' => 'Pass. The agent-order terms on %s have a date and a contact for disputes.',
		);
		return sprintf( $lines[ $id ], $source );
	}

	/**
	 * What to add, per point.
	 *
	 * @return array<string,string>
	 */
	public static function gap_lines() {
		return array(
			'liability'      => 'Say who is responsible when an AI agent picks the wrong product, size, quantity or delivery option.',
			'returns'        => 'Say whether your refund policy applies to orders an AI agent places, and whether any rule differs.',
			'caps'           => 'State a spend limit, a quantity limit, or when a person must confirm an agent-placed order.',
			'permitted'      => 'Say which agents may buy from you, or how an agent should identify itself, or that you do not accept agent orders.',
			'versioncontact' => 'Put an effective date or version, and a dispute contact, on your agent-order terms.',
		);
	}

	/**
	 * Run the five-point check.
	 *
	 * @param array<int,array<string,string>> $docs         Pages that could be read: key, url, kind, text.
	 * @param string|null                     $load_problem Why nothing could be read, when that is the case.
	 * @return array<string,mixed>
	 */
	public static function analyze( $docs, $load_problem = null ) {
		$analyses    = array_map( array( __CLASS__, 'analyze_document' ), $docs );
		$any_mention = false;
		foreach ( $analyses as $a ) {
			if ( $a['any_agent'] ) {
				$any_mention = true;
				break;
			}
		}
		$problem = ( 0 === count( $docs ) ) ? $load_problem : null;
		$looked  = array_values( array_unique( array_column( $docs, 'key' ) ) );
		$fails   = self::fail_lines();
		$points  = array();
		foreach ( self::points() as $def ) {
			$base = $def + array( 'looked' => $looked );
			$id   = $def['id'];
			if ( 'versioncontact' !== $id ) {
				$evidence = array();
				foreach ( $analyses as $a ) {
					foreach ( $a['hits'][ $id ] as $h ) {
						$evidence[] = $h;
					}
				}
				$evidence = array_slice( $evidence, 0, 3 );
				if ( $evidence ) {
					$points[] = $base + array(
						'status'   => self::PASS,
						'line'     => self::pass_line( $id, $evidence[0]['source'] ),
						'evidence' => $evidence,
					);
					continue;
				}
			} else {
				$good = null;
				foreach ( $analyses as $a ) {
					if ( $a['any_agent'] && $a['date'] && $a['contact'] ) {
						$good = $a;
						break;
					}
				}
				if ( $good ) {
					$points[] = $base + array(
						'status'   => self::PASS,
						'line'     => self::pass_line( $id, $good['key'] ),
						'evidence' => array(
							array(
								'text'   => 'date: "' . $good['date'] . '"; contact: ' . ( $good['email'] ? $good['email'] : 'a contact or dispute line' ),
								'source' => $good['key'],
								'url'    => $good['url'],
							),
						),
					);
					continue;
				}
			}
			if ( $problem ) {
				$points[] = $base + array(
					'status'   => self::INCONCLUSIVE,
					'line'     => 'Inconclusive. ' . $problem,
					'evidence' => array(),
				);
				continue;
			}
			if ( $any_mention ) {
				$points[] = $base + array(
					'status'   => self::INCONCLUSIVE,
					'line'     => 'Inconclusive. Your pages mention AI agents or automation, but not clearly enough to tell for this point.',
					'evidence' => array(),
				);
				continue;
			}
			$points[] = $base + array(
				'status'   => self::FAIL,
				'line'     => $fails[ $id ],
				'evidence' => array(),
			);
		}
		$statuses = array_column( $points, 'status' );
		$uniq     = array_unique( $statuses );
		if ( 1 === count( $uniq ) && self::INCONCLUSIVE === $uniq[0] ) {
			$verdict = 'inconclusive';
		} elseif ( 1 === count( $uniq ) && self::PASS === $uniq[0] ) {
			$verdict = 'all-pass';
		} elseif ( 1 === count( $uniq ) && self::FAIL === $uniq[0] ) {
			$verdict = 'all-fail';
		} else {
			$verdict = 'mixed';
		}
		return array(
			'points'  => $points,
			'gaps'    => self::build_gaps( $points ),
			'verdict' => $verdict,
			'problem' => $problem,
		);
	}

	/**
	 * Three to five things to fix, in plain language.
	 *
	 * @param array<int,array<string,mixed>> $points Point results.
	 * @return string[]
	 */
	private static function build_gaps( $points ) {
		$text = self::gap_lines();
		$gaps = array();
		foreach ( $points as $p ) {
			if ( self::PASS !== $p['status'] ) {
				$gaps[] = ( self::FAIL === $p['status'] ? '' : 'Could not confirm: ' ) . $text[ $p['id'] ];
			}
		}
		$extras = array(
			'Link your agent-order terms page from your footer and from your Terms and conditions page so people and tools can find it.',
			'Re-read your agent-order terms when WooCommerce, your payment provider or your own rules change, and update the version date.',
			'Have the finished text read by a qualified lawyer before you rely on it.',
		);
		foreach ( $extras as $x ) {
			if ( count( $gaps ) < 3 ) {
				$gaps[] = $x;
			}
		}
		return array_slice( $gaps, 0, 5 );
	}
}
