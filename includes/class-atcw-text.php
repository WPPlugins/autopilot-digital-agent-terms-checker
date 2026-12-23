<?php
/**
 * Text helpers: HTML to plain lines, sentence splitting. A PHP port of the Agent Terms Checker core text helpers.
 *
 * @package AgentTermsCheckerForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text helpers. No WordPress functions are used, so these can be unit-tested on their own.
 */
final class ATCW_Text {

	/**
	 * Named entities the web checker decodes (same list, same replacements).
	 *
	 * @var array<string,string>
	 */
	const ENTITIES = array(
		'amp'    => '&',
		'lt'     => '<',
		'gt'     => '>',
		'quot'   => '"',
		'apos'   => "'",
		'nbsp'   => ' ',
		'rsquo'  => "'",
		'lsquo'  => "'",
		'rdquo'  => '"',
		'ldquo'  => '"',
		'ndash'  => '-',
		'mdash'  => '-',
		'hellip' => '...',
		'copy'   => '(c)',
	);

	/**
	 * Decode the entities we know about.
	 *
	 * @param string $s Text with entities.
	 * @return string
	 */
	public static function decode_entities( $s ) {
		$s = preg_replace_callback(
			'/&#x([0-9a-f]+);/i',
			static function ( $m ) {
				return self::safe_char( hexdec( $m[1] ) );
			},
			$s
		);
		$s = preg_replace_callback(
			'/&#(\d+);/',
			static function ( $m ) {
				return self::safe_char( (int) $m[1] );
			},
			$s
		);
		return preg_replace_callback(
			'/&([a-z]+);/i',
			static function ( $m ) {
				$name = strtolower( $m[1] );
				return isset( self::ENTITIES[ $name ] ) ? self::ENTITIES[ $name ] : $m[0];
			},
			$s
		);
	}

	/**
	 * A code point as a UTF-8 character, or a space when it is not valid.
	 *
	 * @param int|float $cp Code point.
	 * @return string
	 */
	private static function safe_char( $cp ) {
		$cp = (int) $cp;
		if ( $cp < 0 || $cp > 0x10FFFF || ( $cp >= 0xD800 && $cp <= 0xDFFF ) ) {
			return ' ';
		}
		return html_entity_decode( '&#' . $cp . ';', ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Convert page HTML to line-based text. Headings become "# " lines, list items become "- " lines.
	 *
	 * @param string $html Page content (HTML or block markup).
	 * @return string
	 */
	public static function html_to_text( $html ) {
		if ( ! is_string( $html ) ) {
			return '';
		}
		$h = preg_replace( '/<!--[\s\S]*?-->/u', ' ', $html );
		$h = preg_replace( '/<(script|style|svg|noscript|template|iframe)\b[\s\S]*?<\/\1\s*>/iu', ' ', $h );
		$h = preg_replace( '/<h([1-6])\b[^>]*>/iu', "\n# ", $h );
		$h = preg_replace( '/<\/h[1-6]\s*>/iu', "\n", $h );
		$h = preg_replace( '/<li\b[^>]*>/iu', "\n- ", $h );
		$h = preg_replace( '/<\/li\s*>/iu', "\n", $h );
		$h = preg_replace( '/<(br|hr)\b[^>]*>/iu', "\n", $h );
		$h = preg_replace( '/<\/?(p|div|section|article|ul|ol|table|tr|td|th|blockquote|pre|dl|dt|dd|form|fieldset|aside|details|summary)\b[^>]*>/iu', "\n", $h );
		$h = preg_replace( '/<[^>]*>/u', ' ', $h );
		$h = self::decode_entities( $h );
		return self::normalize_text( $h );
	}

	/**
	 * Normalise plain text: trim every line, drop empty lines.
	 *
	 * @param string $t Text.
	 * @return string
	 */
	public static function normalize_text( $t ) {
		$t     = str_replace( "\r", '', (string) $t );
		$lines = array();
		foreach ( explode( "\n", $t ) as $line ) {
			$line = trim( (string) preg_replace( '/[\t\x{00a0} ]+/u', ' ', $line ) );
			if ( '' !== $line ) {
				$lines[] = $line;
			}
		}
		return implode( "\n", $lines );
	}

	/**
	 * Split one line into sentences.
	 *
	 * @param string $line One line of text.
	 * @return string[]
	 */
	public static function split_sentences( $line ) {
		$parts = preg_split( '/(?<=[.!?])\s+(?=[A-Z0-9"\'(\[])/u', $line );
		if ( false === $parts ) {
			return array( trim( $line ) );
		}
		$out = array();
		foreach ( $parts as $p ) {
			$p = trim( $p );
			if ( '' !== $p ) {
				$out[] = $p;
			}
		}
		return $out;
	}

	/**
	 * Shorten a string to a length, adding an ellipsis.
	 *
	 * @param string $s Text.
	 * @param int    $n Maximum length.
	 * @return string
	 */
	public static function clip( $s, $n = 260 ) {
		if ( mb_strlen( $s, 'UTF-8' ) <= $n ) {
			return $s;
		}
		return rtrim( mb_substr( $s, 0, $n - 1, 'UTF-8' ) ) . "\xE2\x80\xA6";
	}
}
