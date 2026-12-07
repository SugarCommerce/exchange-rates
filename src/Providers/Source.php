<?php
/**
 * Source
 *
 * @package   SugarCommerce\ExchangeRates
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\ExchangeRates\Providers;

use SugarCommerce\ExchangeRates\Provider;
use SugarCommerce\Network\Remote\Service;
use WP_Error;

/**
 * Class Source
 *
 * What the free, keyless sources share: no key, no cache of their own (the
 * caller keeps the snapshot), and one plain GET of a public file with a
 * short timeout and nothing about the site in it.
 *
 * @since 1.0.0
 */
abstract class Source extends Service implements Provider {

	/**
	 * The family every exchange-rate source's cache keys start with.
	 */
	protected const string CACHE_GROUP = 'exchangerates';

	/**
	 * Seconds a request may take.
	 */
	protected const int TIMEOUT = 10;

	/**
	 * Build the client.
	 *
	 * @since 1.0.0
	 *
	 * @param array $args Network's Service settings: `cache`, `cache_ttl`,
	 *                    `failure_ttl`. Answers are not cached by default.
	 */
	public function __construct( array $args = array() ) {
		parent::__construct( '', $args + array( 'cache' => false ) );
	}

	/**
	 * GET a public file.
	 *
	 * @param string $url    The address.
	 * @param string $accept What it is.
	 *
	 * @return array{status: int, body: string, data: mixed}|WP_Error
	 * @since 1.0.0
	 */
	protected function get( string $url, string $accept ): array|WP_Error {
		return $this->request(
			'GET',
			$url,
			array(
				'timeout'     => static::TIMEOUT,
				'redirection' => 2,
				'cookies'     => array(),
				'user-agent'  => 'SugarCommerce exchange rates',
				'headers'     => array( 'Accept' => $accept ),
			)
		);
	}

	/**
	 * An answer that was not the file asked for.
	 *
	 * @param string $url    The address.
	 * @param int    $status Its status.
	 *
	 * @return WP_Error
	 * @since 1.0.0
	 */
	protected function bad_status( string $url, int $status ): WP_Error {
		return $this->error(
			'api_error',
			/* translators: 1: the service's name, 2: the HTTP status code, 3: the address asked. */
			sprintf( __( '%1$s returned HTTP %2$d (%3$s).', 'sugarcommerce' ), static::NAME, $status, $url ),
			array( 'status' => $status )
		);
	}
}
