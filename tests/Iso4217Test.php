<?php
/**
 * ISO 4217 tests.
 *
 * @package SugarCommerce\ExchangeRates
 */

declare( strict_types=1 );

namespace SugarCommerce\ExchangeRates\Tests;

use PHPUnit\Framework\TestCase;
use SugarCommerce\ExchangeRates\Iso4217;
use SugarCommerce\ExchangeRates\Providers\CurrencyApi;
use SugarCommerce\ExchangeRates\Rates;
use SugarCommerce\ExchangeRates\Tests\Support\FakeHttp;

/**
 * Class Iso4217Test
 */
final class Iso4217Test extends TestCase {

	protected function setUp(): void {
		xr_reset();
	}

	public function test_the_active_currencies_and_nothing_else(): void {
		$codes = Iso4217::codes();

		$this->assertCount( 155, $codes );
		$this->assertSame( $codes, array_values( array_unique( $codes ) ) );

		foreach ( array( 'USD', 'EUR', 'GBP', 'JPY', 'BRL', 'INR', 'ZAR', 'XCG', 'SLE', 'ZWG', 'VES', 'XOF' ) as $code ) {
			$this->assertContains( $code, $codes, $code );
		}

		// Coins, metals, funds, testing codes and currencies withdrawn.
		foreach ( array( 'BTC', 'ETH', 'XAU', 'XAG', 'XDR', 'CLF', 'XTS', 'XXX', 'DEM', 'FRF', 'HRK', 'BGN', 'ANG', 'SLL', 'ZWL', 'CUC', 'CNH' ) as $code ) {
			$this->assertNotContains( $code, $codes, $code );
			$this->assertFalse( Iso4217::has( $code ), $code );
		}

		$this->assertTrue( Iso4217::has( ' brl ' ) );
	}

	public function test_every_currency_has_a_name_and_a_flag(): void {
		foreach ( Iso4217::codes() as $code ) {
			$this->assertMatchesRegularExpression( '/^[A-Z]{3}$/', $code );
			$this->assertNotSame( $code, Iso4217::name( $code ), $code );
			$this->assertMatchesRegularExpression( '/^[A-Z]{2}$/', Iso4217::country( $code ), $code );
		}

		$this->assertSame( 'Brazilian Real', Iso4217::name( 'brl' ) );
		$this->assertSame( 'EU', Iso4217::country( 'EUR' ) );
		$this->assertSame( 'CM', Iso4217::country( 'XAF' ) );
		$this->assertSame( 'BTC', Iso4217::name( 'BTC' ) );
		$this->assertSame( '', Iso4217::country( 'BTC' ) );
	}

	public function test_only_keeps_the_active_ones_in_order(): void {
		$this->assertSame( array( 'USD', 'BRL' ), Iso4217::only( array( 'usd', 'btc', 'BRL', 'USD', 'xau', '' ) ) );
	}

	public function test_the_currency_a_country_issues(): void {
		$this->assertSame( 'IRR', Iso4217::issued_by( 'ir' ) );
		$this->assertSame( 'VES', Iso4217::issued_by( 'VE' ) );
		$this->assertSame( 'EUR', Iso4217::issued_by( 'EU' ) );
		$this->assertSame( '', Iso4217::issued_by( 'DE' ), 'A member of the euro area issues none of its own.' );
		$this->assertSame( '', Iso4217::issued_by( 'EC' ), 'Ecuador spends the dollar.' );
	}

	public function test_asking_for_every_currency_leaves_out_coins_metals_and_the_old(): void {
		FakeHttp::json(
			array(
				'date' => '2026-12-04',
				'gbp'  => array(
					'usd' => 1.27,
					'brl' => 7.01,
					'inr' => 113.2,
					'zar' => 23.4,
					'btc' => 0.0000141,
					'eth' => 0.00042,
					'xau' => 0.00048,
					'dem' => 2.2,
					'ggp' => 1,
					'gbp' => 1,
				),
			)
		);

		$snapshot = Rates::fetch( 'GBP', Iso4217::codes(), array( new CurrencyApi() ) );

		$this->assertSame( array( 'BRL', 'INR', 'USD', 'ZAR' ), $snapshot->codes() );
		$this->assertSame( 1, FakeHttp::count(), 'Every currency is one file.' );
	}
}
