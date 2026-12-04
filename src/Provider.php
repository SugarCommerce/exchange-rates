<?php
/**
 * Provider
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
 * Interface Provider
 *
 * A source of exchange rates: the two this package ships, or a paid API a
 * shop brings (Open Exchange Rates, Fixer, its bank's own feed).
 *
 * @since 1.0.0
 */
interface Provider {

	/**
	 * The provider's id, for error codes and logs: `currency_api`.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_id(): string;

	/**
	 * The provider's name, for a person: "European Central Bank".
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function get_name(): string;

	/**
	 * Today's rates from a base currency.
	 *
	 * @since 1.0.0
	 *
	 * @param string   $base  The base, an ISO 4217 code.
	 * @param string[] $codes The currencies wanted, upper-case ISO codes.
	 *
	 * @return Snapshot|WP_Error What it has of them; an error when it has
	 *                           nothing usable.
	 */
	public function fetch( string $base, array $codes ): Snapshot|WP_Error;
}
