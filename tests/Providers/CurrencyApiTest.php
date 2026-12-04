<?php
/**
 * Currency API tests.
 *
 * @package SugarCommerce\ExchangeRates
 */

declare( strict_types=1 );

namespace SugarCommerce\ExchangeRates\Tests\Providers;

use PHPUnit\Framework\TestCase;
use SugarCommerce\ExchangeRates\Providers\CurrencyApi;
use SugarCommerce\ExchangeRates\Snapshot;
use SugarCommerce\ExchangeRates\Tests\Support\FakeHttp;
use WP_Error;

/**
 * Class CurrencyApiTest
 */
final class CurrencyApiTest extends TestCase {

	protected function setUp(): void {
		xr_reset();
	}

	/**
	 * A day's file for GBP.
	 *
	 * @return array
	 */
	private function file(): array {
		return array(
			'date' => '2026-12-04',
			'gbp'  => array(
				'usd' => 1.27436789,
				'eur' => 1.1576,
				'jpy' => 192.98765,
				'idr' => 20512.3,
				'btc' => 0.0000141234,
				'gbp' => 1,
			),
		);
	}

	public function test_reads_jsdelivr_first(): void {
		FakeHttp::json( $this->file() );

		$snapshot = ( new CurrencyApi() )->fetch( 'GBP', array( 'USD', 'EUR', 'JPY', 'XYZ', 'GBP' ) );

		$this->assertInstanceOf( Snapshot::class, $snapshot );
		$this->assertSame( 'GBP', $snapshot->base );
		$this->assertSame( array( 'EUR', 'JPY', 'USD' ), $snapshot->codes() );
		$this->assertSame( 1.2744, $snapshot->rate( 'USD' ) );
		$this->assertSame( 192.9877, $snapshot->rate( 'JPY' ) );
		$this->assertSame( '2026-12-04', $snapshot->dates['EUR'] );
		$this->assertSame( 'currency-api (jsDelivr)', $snapshot->source );

		$this->assertSame( 1, FakeHttp::count() );
		$this->assertSame( 'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/gbp.min.json', FakeHttp::last()['url'] );
		$this->assertSame( 'GET', FakeHttp::last()['method'] );
		$this->assertSame( array(), FakeHttp::last()['args']['cookies'] );
		$this->assertLessThanOrEqual( 10, FakeHttp::last()['args']['timeout'] );
	}

	public function test_keeps_four_significant_digits_below_one(): void {
		FakeHttp::json( $this->file() );

		$snapshot = ( new CurrencyApi() )->fetch( 'gbp', array( 'BTC' ) );

		$this->assertSame( 0.00001412, $snapshot->rate( 'BTC' ) );
	}

	public function test_falls_back_to_the_mirror_on_a_server_error(): void {
		FakeHttp::raw( 'Bad gateway', 502 );
		FakeHttp::json( $this->file() );

		$snapshot = ( new CurrencyApi() )->fetch( 'GBP', array( 'USD' ) );

		$this->assertInstanceOf( Snapshot::class, $snapshot );
		$this->assertSame( 'currency-api (Cloudflare Pages)', $snapshot->source );
		$this->assertSame( 2, FakeHttp::count() );
		$this->assertSame( 'https://latest.currency-api.pages.dev/v1/currencies/gbp.min.json', FakeHttp::last()['url'] );
	}

	public function test_falls_back_when_the_file_has_no_rates_for_the_base(): void {
		FakeHttp::json(
			array(
				'date' => '2026-12-04',
				'eur'  => array( 'usd' => 1.08 ),
			)
		);
		FakeHttp::json( $this->file() );

		$snapshot = ( new CurrencyApi() )->fetch( 'GBP', array( 'USD' ) );

		$this->assertSame( 'currency-api (Cloudflare Pages)', $snapshot->source );
	}

	public function test_falls_back_on_a_transport_failure(): void {
		FakeHttp::fail();
		FakeHttp::json( $this->file() );

		$this->assertInstanceOf( Snapshot::class, ( new CurrencyApi() )->fetch( 'GBP', array( 'USD' ) ) );
	}

	public function test_an_error_when_both_fail(): void {
		FakeHttp::raw( 'Down', 503 );
		FakeHttp::raw( 'not json' );

		$answer = ( new CurrencyApi() )->fetch( 'GBP', array( 'USD' ) );

		$this->assertInstanceOf( WP_Error::class, $answer );
		$this->assertSame( 'currency_api_unavailable', $answer->get_error_code() );
		$this->assertStringContainsString( '503', $answer->get_error_message() );
		$this->assertSame( 2, FakeHttp::count() );
	}

	public function test_refuses_a_base_that_is_not_a_code_without_asking(): void {
		$answer = ( new CurrencyApi() )->fetch( '../x', array( 'USD' ) );

		$this->assertInstanceOf( WP_Error::class, $answer );
		$this->assertSame( 0, FakeHttp::count() );
	}
}
