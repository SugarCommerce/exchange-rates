<?php
/**
 * European Central Bank
 *
 * @package   SugarCommerce\ExchangeRates
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\ExchangeRates\Providers;

use SugarCommerce\ExchangeRates\Rates;
use SugarCommerce\ExchangeRates\Snapshot;
use WP_Error;

/**
 * Class Ecb
 *
 * The European Central Bank's euro foreign exchange reference rates
 * (https://www.ecb.europa.eu/stats/policy_and_exchange_rates/euro_reference_exchange_rates/html/index.en.html):
 * about thirty currencies against the euro, published each working day
 * around 16:00 CET as one public XML file. No key.
 *
 * The euro is its base. Any other base it covers is worked out through it:
 * 1 GBP in dollars is the dollar's rate over the pound's, and 1 GBP in
 * euros is one over the pound's.
 *
 * @since 1.0.0
 */
class Ecb extends Source {

	/**
	 * The source's id: part of its cache keys and error codes.
	 */
	protected const string ID = 'ecb';

	/**
	 * The source's name, for error messages.
	 */
	protected const string NAME = 'European Central Bank';

	/**
	 * The day's reference rates.
	 *
	 * @var string
	 */
	public const string URL = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';

	/**
	 * What a snapshot from here says it came from.
	 *
	 * @var string
	 */
	public const string SOURCE = 'European Central Bank';

	/**
	 * Today's reference rates from a base it covers.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $base  The base.
	 * @param string[] $codes The currencies wanted.
	 *
	 * @return Snapshot|WP_Error
	 */
	public function fetch( string $base, array $codes ): Snapshot|WP_Error {
		$response = $this->get( self::URL, 'application/xml, text/xml' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( $response['status'] < 200 || $response['status'] >= 300 ) {
			return $this->bad_status( self::URL, $response['status'] );
		}

		[ $date, $euro ] = self::parse( $response['body'] );

		if ( array() === $euro ) {
			return $this->error(
				'bad_response',
				/* translators: %s: the service's name. */
				sprintf( __( '%s sent a file without any rates.', 'sugarcommerce' ), static::NAME )
			);
		}

		$base = strtoupper( trim( $base ) );
		$per  = $euro[ $base ] ?? null;

		if ( null === $per ) {
			return $this->error(
				'base_not_covered',
				/* translators: 1: the service's name, 2: a currency code. */
				sprintf( __( '%1$s does not publish a rate for %2$s.', 'sugarcommerce' ), static::NAME, $base )
			);
		}

		$rates = array();
		$dates = array();

		foreach ( $codes as $code ) {
			$code = strtoupper( (string) $code );
			$rate = $euro[ $code ] ?? null;

			if ( null !== $rate && $code !== $base ) {
				$rates[ $code ] = Rates::round( $rate / $per );
				$dates[ $code ] = $date;
			}
		}

		return new Snapshot( $base, $rates, $dates, self::SOURCE );
	}

	/**
	 * The file's date and its rates from the euro, the euro's own among them.
	 *
	 * Read tag by tag rather than as XML, so nothing in the file is loaded
	 * as a document -- no entity, no external reference -- and attributes in
	 * either order, quoted either way, read alike.
	 *
	 * @since 1.0.0
	 *
	 * @param string $xml The file.
	 *
	 * @return array{0: string, 1: array<string, float>} The date (`Y-m-d`,
	 *                                                  or ''), and code => rate.
	 */
	public static function parse( string $xml ): array {
		$date  = '';
		$rates = array();

		preg_match_all( '/<(?:[A-Za-z0-9_-]+:)?Cube\b([^>]*)>/', $xml, $tags );

		foreach ( $tags[1] as $attributes ) {
			preg_match_all( '/([A-Za-z]+)\s*=\s*(["\'])(.*?)\2/', $attributes, $pairs, PREG_SET_ORDER );

			$found = array();

			foreach ( $pairs as $pair ) {
				$found[ strtolower( $pair[1] ) ] = trim( $pair[3] );
			}

			if ( '' === $date && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $found['time'] ?? '' ) ) {
				$date = $found['time'];
			}

			$code = strtoupper( $found['currency'] ?? '' );
			$rate = $found['rate'] ?? '';

			if ( 1 === preg_match( '/^[A-Z]{3}$/', $code ) && is_numeric( $rate ) && (float) $rate > 0 ) {
				$rates[ $code ] = (float) $rate;
			}
		}

		if ( array() !== $rates ) {
			$rates['EUR'] = 1.0;
		}

		return array( $date, $rates );
	}
}
