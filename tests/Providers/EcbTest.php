<?php
/**
 * European Central Bank tests.
 *
 * @package SugarCommerce\ExchangeRates
 */

declare( strict_types=1 );

namespace SugarCommerce\ExchangeRates\Tests\Providers;

use PHPUnit\Framework\TestCase;
use SugarCommerce\ExchangeRates\Providers\Ecb;
use SugarCommerce\ExchangeRates\Snapshot;
use SugarCommerce\ExchangeRates\Tests\Support\FakeHttp;
use WP_Error;

/**
 * Class EcbTest
 */
final class EcbTest extends TestCase {

	/**
	 * The day's file, as the bank writes it.
	 */
	private const string XML = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<gesmes:Envelope xmlns:gesmes="http://www.gesmes.org/xml/2002-08-01" xmlns="http://www.ecb.int/vocabulary/2002-08-01/eurofxref">
	<gesmes:subject>Reference rates</gesmes:subject>
	<gesmes:Sender>
		<gesmes:name>European Central Bank</gesmes:name>
	</gesmes:Sender>
	<Cube>
		<Cube time='2026-12-04'>
			<Cube currency='USD' rate='1.0800'/>
			<Cube currency='JPY' rate='162.00'/>
			<Cube rate="0.8500" currency="GBP" />
			<Cube currency='CHF' rate='0.9400'/>
		</Cube>
	</Cube>
</gesmes:Envelope>
XML;

	protected function setUp(): void {
		xr_reset();
	}

	public function test_parse_reads_the_date_and_every_rate(): void {
		[ $date, $rates ] = Ecb::parse( self::XML );

		$this->assertSame( '2026-12-04', $date );
		$this->assertSame(
			array(
				'USD' => 1.08,
				'JPY' => 162.0,
				'GBP' => 0.85,
				'CHF' => 0.94,
				'EUR' => 1.0,
			),
			$rates
		);
	}

	public function test_rates_from_the_euro(): void {
		FakeHttp::raw( self::XML );

		$snapshot = ( new Ecb() )->fetch( 'EUR', array( 'USD', 'GBP', 'SEK' ) );

		$this->assertInstanceOf( Snapshot::class, $snapshot );
		$this->assertSame( array( 'GBP', 'USD' ), $snapshot->codes() );
		$this->assertSame( 1.08, $snapshot->rate( 'USD' ) );
		$this->assertSame( '2026-12-04', $snapshot->dates['GBP'] );
		$this->assertSame( 'European Central Bank', $snapshot->source );
		$this->assertSame( Ecb::URL, FakeHttp::last()['url'] );
	}

	public function test_rates_crossed_through_the_euro_to_another_base(): void {
		FakeHttp::raw( self::XML );

		$snapshot = ( new Ecb() )->fetch( 'gbp', array( 'USD', 'EUR', 'JPY', 'GBP', 'NZD' ) );

		$this->assertSame( 'GBP', $snapshot->base );
		$this->assertSame( array( 'EUR', 'JPY', 'USD' ), $snapshot->codes() );

		// 1.08 / 0.85, 1 / 0.85 and 162 / 0.85, to four places.
		$this->assertSame( 1.2706, $snapshot->rate( 'USD' ) );
		$this->assertSame( 1.1765, $snapshot->rate( 'EUR' ) );
		$this->assertSame( 190.5882, $snapshot->rate( 'JPY' ) );
	}

	public function test_a_base_it_does_not_publish_is_an_error(): void {
		FakeHttp::raw( self::XML );

		$answer = ( new Ecb() )->fetch( 'NGN', array( 'USD' ) );

		$this->assertInstanceOf( WP_Error::class, $answer );
		$this->assertSame( 'ecb_base_not_covered', $answer->get_error_code() );
	}

	public function test_a_bad_status_or_empty_file_is_an_error(): void {
		FakeHttp::raw( 'Down', 500 );
		FakeHttp::raw( '<html>Maintenance</html>' );

		$this->assertSame( 'ecb_api_error', ( new Ecb() )->fetch( 'EUR', array( 'USD' ) )->get_error_code() );
		$this->assertSame( 'ecb_bad_response', ( new Ecb() )->fetch( 'EUR', array( 'USD' ) )->get_error_code() );
	}
}
