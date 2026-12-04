<?php
/**
 * Rates tests.
 *
 * @package SugarCommerce\ExchangeRates
 */

declare( strict_types=1 );

namespace SugarCommerce\ExchangeRates\Tests;

use PHPUnit\Framework\TestCase;
use SugarCommerce\ExchangeRates\Provider;
use SugarCommerce\ExchangeRates\Rates;
use SugarCommerce\ExchangeRates\Snapshot;
use WP_Error;

/**
 * Class RatesTest
 */
final class RatesTest extends TestCase {

	/**
	 * A provider that answers from a list, and remembers what it was asked.
	 *
	 * @param string                   $name   Its name.
	 * @param array<string, float>|null $rates What it has; null to fail.
	 * @param string                   $base   The base it answers for.
	 *
	 * @return Provider
	 */
	private function provider( string $name, ?array $rates, string $base = 'GBP' ): Provider {
		return new class( $name, $rates, $base ) implements Provider {

			/**
			 * The codes each call asked for.
			 *
			 * @var array<int, string[]>
			 */
			public array $asked = array();

			/**
			 * @param string     $name  Name.
			 * @param array|null $rates Rates.
			 * @param string     $base  Base.
			 */
			public function __construct( private string $name, private ?array $rates, private string $base ) {}

			public function get_id(): string {
				return strtolower( $this->name );
			}

			public function get_name(): string {
				return $this->name;
			}

			public function fetch( string $base, array $codes ): Snapshot|WP_Error {
				$this->asked[] = $codes;

				if ( null === $this->rates ) {
					return new WP_Error( 'down', $this->name . ' is down.' );
				}

				$rates = array_intersect_key( $this->rates, array_flip( $codes ) );

				return new Snapshot( $this->base, $rates, array_fill_keys( array_keys( $rates ), '2026-12-04' ), $this->name . ' feed' );
			}
		};
	}

	public function test_asks_the_next_only_for_what_is_missing(): void {
		$first  = $this->provider( 'First', array( 'USD' => 1.27 ) );
		$second = $this->provider(
			'Second',
			array(
				'USD' => 9.99,
				'EUR' => 1.18,
			)
		);
		$third  = $this->provider( 'Third', array( 'JPY' => 190.0 ) );

		$snapshot = Rates::fetch( 'gbp', array( 'usd', 'EUR', 'GBP', 'JPY', 'bad!' ), array( $first, 'not a provider', $second, $third ) );

		$this->assertSame( 1.27, $snapshot->rate( 'USD' ) );
		$this->assertSame( 1.18, $snapshot->rate( 'EUR' ) );
		$this->assertSame( 190.0, $snapshot->rate( 'JPY' ) );
		$this->assertSame( 'First feed + Second feed + Third feed', $snapshot->source );
		$this->assertSame( array( '2026-12-04' ), array_values( array_unique( $snapshot->dates ) ) );

		$this->assertSame( array( array( 'USD', 'EUR', 'JPY' ) ), $first->asked );
		$this->assertSame( array( array( 'EUR', 'JPY' ) ), $second->asked );
		$this->assertSame( array( array( 'JPY' ) ), $third->asked );
	}

	public function test_stops_asking_once_everything_has_a_rate(): void {
		$first  = $this->provider( 'First', array( 'USD' => 1.27 ) );
		$second = $this->provider( 'Second', array( 'USD' => 1.0 ) );

		Rates::fetch( 'GBP', array( 'USD' ), array( $first, $second ) );

		$this->assertSame( array(), $second->asked );
	}

	public function test_passes_over_a_failure_and_another_base(): void {
		$down  = $this->provider( 'Down', null );
		$euro  = $this->provider( 'Euro', array( 'USD' => 1.08 ), 'EUR' );
		$works = $this->provider( 'Works', array( 'USD' => 1.27 ) );

		$snapshot = Rates::fetch( 'GBP', array( 'USD' ), array( $down, $euro, $works ) );

		$this->assertSame( 1.27, $snapshot->rate( 'USD' ) );
		$this->assertSame( 'Works feed', $snapshot->source );
	}

	public function test_an_error_naming_each_failure_when_nothing_came_back(): void {
		$answer = Rates::fetch( 'GBP', array( 'USD' ), array( $this->provider( 'One', null ), $this->provider( 'Two', null ) ) );

		$this->assertInstanceOf( WP_Error::class, $answer );
		$this->assertSame( 'exchange_rates_failed', $answer->get_error_code() );
		$this->assertStringContainsString( 'One: One is down.', $answer->get_error_message() );
		$this->assertStringContainsString( 'Two: Two is down.', $answer->get_error_message() );
	}

	public function test_nothing_wanted_asks_nobody(): void {
		$provider = $this->provider( 'One', array( 'USD' => 1.0 ) );
		$answer   = Rates::fetch( 'GBP', array( 'GBP' ), array( $provider ) );

		$this->assertInstanceOf( Snapshot::class, $answer );
		$this->assertTrue( $answer->is_empty() );
		$this->assertSame( array(), $provider->asked );
	}

	public function test_round(): void {
		$this->assertSame( 1.2744, Rates::round( 1.27436789 ) );
		$this->assertSame( 0.00006123, Rates::round( 0.00006123456 ) );
		$this->assertSame( 0.8547, Rates::round( 0.854712 ) );
		$this->assertSame( 0.0, Rates::round( 0.0 ) );
		$this->assertSame( 1.23456789, Rates::round( 1.23456789, 0 ) );
	}
}
