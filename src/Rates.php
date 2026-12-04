<?php
/**
 * Rates
 *
 * @package   SugarCommerce\ExchangeRates
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\ExchangeRates;

use WP_Error;

/**
 * Class Rates
 *
 * Asking providers in turn until every currency has a rate.
 *
 * @since 1.0.0
 */
final class Rates {

	/**
	 * Decimal places a rate is kept to.
	 *
	 * @since 1.0.0
	 */
	public const int PRECISION = 4;

	/**
	 * Today's rates, from the first provider that has each.
	 *
	 * The first is asked for every currency; each after it only for those
	 * still missing. A provider that fails, or answers for another base,
	 * is passed over. Something that is not a Provider is ignored.
	 *
	 * @since 1.0.0
	 *
	 * @param string $base      The base, an ISO 4217 code.
	 * @param array  $codes     The currencies wanted.
	 * @param array  $providers Provider objects, in the order to ask them.
	 *
	 * @return Snapshot|WP_Error What came back, even if not every currency
	 *                           did; an error (`exchange_rates_failed`,
	 *                           with each provider's) when nothing did.
	 */
	public static function fetch( string $base, array $codes, array $providers ): Snapshot|WP_Error {
		$base    = strtoupper( trim( $base ) );
		$missing = array();

		foreach ( $codes as $code ) {
			$code = strtoupper( trim( (string) $code ) );

			if ( 1 === preg_match( '/^[A-Z]{3}$/', $code ) && $code !== $base ) {
				$missing[ $code ] = true;
			}
		}

		$rates    = array();
		$dates    = array();
		$sources  = array();
		$failures = array();

		foreach ( $providers as $provider ) {
			if ( array() === $missing ) {
				break;
			}

			if ( ! $provider instanceof Provider ) {
				continue;
			}

			$answer = $provider->fetch( $base, array_keys( $missing ) );

			if ( is_wp_error( $answer ) ) {
				$failures[] = $provider->get_name() . ': ' . $answer->get_error_message();
				continue;
			}

			if ( ! $answer instanceof Snapshot || $answer->base !== $base ) {
				continue;
			}

			$given = array_intersect_key( $answer->rates, $missing );

			if ( array() === $given ) {
				continue;
			}

			$rates  += $given;
			$dates  += array_intersect_key( $answer->dates, $given );
			$missing = array_diff_key( $missing, $given );

			$sources[] = '' !== $answer->source ? $answer->source : $provider->get_name();
		}

		if ( array() === $rates && array() !== $failures ) {
			return new WP_Error(
				'exchange_rates_failed',
				/* translators: %s: each source's error, one after another. */
				sprintf( __( 'No exchange rates could be fetched. %s', 'sugarcommerce' ), implode( ' ', $failures ) ),
				array( 'failures' => $failures )
			);
		}

		return new Snapshot( $base, $rates, $dates, implode( ' + ', array_unique( $sources ) ) );
	}

	/**
	 * A rate rounded as it is kept.
	 *
	 * To four decimal places, and never to fewer than four significant
	 * digits: a rate below one keeps four after its leading zeros, so one
	 * unit of a weak currency is not rounded to nothing (one rupiah is
	 * 0.0000612 dollars; four places would make it 0.0001, 63% out). As
	 * `@arraypress/exchange-rates` rounds.
	 *
	 * @since 1.0.0
	 *
	 * @param float $value  The rate.
	 * @param int   $places Decimal places; significant digits below one.
	 *
	 * @return float
	 */
	public static function round( float $value, int $places = self::PRECISION ): float {
		if ( $places < 1 || 0.0 === $value || ! is_finite( $value ) ) {
			return $value;
		}

		if ( abs( $value ) < 1 ) {
			return (float) sprintf( '%.' . ( $places - 1 ) . 'e', $value );
		}

		return round( $value, $places );
	}
}
