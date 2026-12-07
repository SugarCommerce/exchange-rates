<?php
/**
 * Currency API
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
 * The free `@fawazahmed0/currency-api` dataset (CC0, republished daily,
 * https://github.com/fawazahmed0/exchange-api): one public JSON file per
 * base currency, on jsDelivr's CDN, and -- as the dataset's README asks
 * callers to do when jsDelivr fails -- its own mirror on Cloudflare Pages.
 * The logic is `@arraypress/exchange-rates`' `fetchRates()`.
 *
 * No key and no account. Each request is a plain GET of a file named by the
 * base currency; nothing else is sent.
 *
 * @since 1.0.0
 */
class CurrencyApi extends Source {

	/**
	 * The source's id: part of its cache keys and error codes.
	 */
	protected const string ID = 'currency_api';

	/**
	 * The source's name, for error messages.
	 */
	protected const string NAME = 'Currency API';

	/**
	 * The files asked for, in order, `{base}` the lower-case code, with what
	 * each answer's snapshot says it came from.
	 *
	 * @var array<string, string>
	 */
	public const array ENDPOINTS = array(
		'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/{base}.min.json' => 'currency-api (jsDelivr)', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- An exchange-rate API asked from the server, not a script or style.
		'https://latest.currency-api.pages.dev/v1/currencies/{base}.min.json' => 'currency-api (Cloudflare Pages)',
	);

	/**
	 * Today's rates: from jsDelivr, or from the mirror when jsDelivr gives
	 * an error, a bad status or a file without the base's rates.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $base  The base.
	 * @param string[] $codes The currencies wanted.
	 *
	 * @return Snapshot|WP_Error
	 */
	public function fetch( string $base, array $codes ): Snapshot|WP_Error {
		$lower = strtolower( trim( $base ) );

		if ( 1 !== preg_match( '/^[a-z]{3}$/', $lower ) ) {
			return $this->error( 'invalid_base', __( 'Not a currency code.', 'sugarcommerce' ) );
		}

		$failures = array();

		foreach ( self::ENDPOINTS as $template => $source ) {
			$url    = str_replace( '{base}', $lower, $template );
			$answer = $this->read( $url, $lower, $codes, $source );

			if ( $answer instanceof Snapshot ) {
				return $answer;
			}

			$failures[] = $answer->get_error_message();
		}

		return $this->error( 'unavailable', implode( ' ', $failures ) );
	}

	/**
	 * One endpoint's answer.
	 *
	 * @param string   $url    The address.
	 * @param string   $base   The lower-case base.
	 * @param string[] $codes  The currencies wanted.
	 * @param string   $source What to call it.
	 *
	 * @return Snapshot|WP_Error
	 * @since 1.0.0
	 */
	private function read( string $url, string $base, array $codes, string $source ): Snapshot|WP_Error {
		$response = $this->get( $url, 'application/json' );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( $response['status'] < 200 || $response['status'] >= 300 ) {
			return $this->bad_status( $url, $response['status'] );
		}

		$data = $response['data'];
		$all  = is_array( $data ) ? ( $data[ $base ] ?? null ) : null;

		if ( ! is_array( $all ) ) {
			return $this->error(
				'bad_response',
				/* translators: 1: the service's name, 2: the address asked. */
				sprintf( __( '%1$s sent a file without the rates asked for (%2$s).', 'sugarcommerce' ), static::NAME, $url )
			);
		}

		$date  = is_string( $data['date'] ?? null ) ? $data['date'] : '';
		$rates = array();
		$dates = array();

		foreach ( $codes as $code ) {
			$code  = strtoupper( (string) $code );
			$value = $all[ strtolower( $code ) ] ?? null;

			if ( ( is_int( $value ) || is_float( $value ) ) && $value > 0 ) {
				$rates[ $code ] = Rates::round( (float) $value );
				$dates[ $code ] = $date;
			}
		}

		return new Snapshot( $base, $rates, $dates, $source );
	}
}
