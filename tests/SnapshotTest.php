<?php
/**
 * Snapshot tests.
 *
 * @package SugarCommerce\ExchangeRates
 */

declare( strict_types=1 );

namespace SugarCommerce\ExchangeRates\Tests;

use PHPUnit\Framework\TestCase;
use SugarCommerce\ExchangeRates\Snapshot;

/**
 * Class SnapshotTest
 */
final class SnapshotTest extends TestCase {

	/**
	 * A GBP snapshot of three rates.
	 *
	 * @return Snapshot
	 */
	private function gbp(): Snapshot {
		return new Snapshot(
			'gbp',
			array(
				'usd' => 1.27,
				'EUR' => 1.18,
				'JPY' => 192.5,
			),
			array(
				'USD' => '2026-12-04',
				'EUR' => '2026-12-04',
				'JPY' => '2026-12-01',
			),
			'test'
		);
	}

	public function test_codes_are_upper_cased_and_bad_rates_left_out(): void {
		$snapshot = new Snapshot(
			' gbp ',
			array(
				'usd'  => '1.27',
				'GBP'  => 1.0,
				'XX'   => 2.0,
				'EUR'  => 0,
				'JPY'  => -3,
				'CHF'  => 'abc',
				'SEK'  => INF,
				'NOK'  => 13.6,
			),
			array(
				'USD' => '2026-12-04',
				'NOK' => 'yesterday',
			)
		);

		$this->assertSame( 'GBP', $snapshot->base );
		$this->assertSame( array( 'NOK', 'USD' ), $snapshot->codes() );
		$this->assertSame( 1.27, $snapshot->rate( 'usd' ) );
		$this->assertSame( array( 'USD' => '2026-12-04' ), $snapshot->dates );
	}

	public function test_rate_of_the_base_is_one_and_of_a_missing_code_null(): void {
		$snapshot = $this->gbp();

		$this->assertSame( 1.0, $snapshot->rate( 'GBP' ) );
		$this->assertNull( $snapshot->rate( 'CHF' ) );
		$this->assertFalse( $snapshot->is_empty() );
		$this->assertTrue( ( new Snapshot( 'GBP', array(), array() ) )->is_empty() );
	}

	public function test_date_is_the_newest(): void {
		$this->assertSame( '2026-12-04', $this->gbp()->date() );
		$this->assertSame( '', ( new Snapshot( 'GBP', array(), array() ) )->date() );
	}

	public function test_round_trip(): void {
		$snapshot = $this->gbp();
		$data     = $snapshot->to_array();

		$this->assertSame( '2026-12-04', $data['date'] );
		$this->assertSame( 'test', $data['source'] );
		$this->assertEquals( $snapshot, Snapshot::from_array( $data ) );
		$this->assertEquals( $snapshot, Snapshot::from_array( json_decode( (string) json_encode( $data ), true ) ) );
	}

	public function test_from_array_refuses_what_is_not_a_snapshot(): void {
		$this->assertNull( Snapshot::from_array( null ) );
		$this->assertNull( Snapshot::from_array( 'GBP' ) );
		$this->assertNull( Snapshot::from_array( array( 'rates' => array() ) ) );
		$this->assertNull( Snapshot::from_array( array( 'base' => 'GBP' ) ) );
		$this->assertNull( Snapshot::from_array( array( 'base' => 'GB', 'rates' => array() ) ) );
		$this->assertNull( Snapshot::from_array( array( 'base' => 'GBP', 'rates' => 'USD' ) ) );
	}

	public function test_from_array_gives_undated_rates_the_snapshot_date(): void {
		$snapshot = Snapshot::from_array(
			array(
				'base'  => 'GBP',
				'date'  => '2026-12-03',
				'rates' => array(
					'USD' => 1.27,
					'EUR' => -1,
				),
			)
		);

		$this->assertSame( array( 'USD' => 1.27 ), $snapshot->rates );
		$this->assertSame( array( 'USD' => '2026-12-03' ), $snapshot->dates );
	}

	public function test_only_and_without(): void {
		$snapshot = $this->gbp();

		$this->assertSame( array( 'EUR', 'USD' ), $snapshot->only( array( 'usd', 'eur', 'chf' ) )->codes() );
		$this->assertSame( array( 'JPY' ), $snapshot->without( array( 'usd', 'EUR' ) )->codes() );
		$this->assertSame( array( 'JPY' => '2026-12-01' ), $snapshot->without( array( 'USD', 'EUR' ) )->dates );
	}

	public function test_carry_fills_gaps_with_their_own_dates(): void {
		$today = new Snapshot( 'GBP', array( 'USD' => 1.28 ), array( 'USD' => '2026-12-05' ), 'today' );
		$both  = $today->carry( $this->gbp() );

		$this->assertSame( 1.28, $both->rate( 'USD' ) );
		$this->assertSame( 192.5, $both->rate( 'JPY' ) );
		$this->assertSame( '2026-12-01', $both->dates['JPY'] );
		$this->assertSame( '2026-12-05', $both->dates['USD'] );
		$this->assertSame( 'today', $both->source );
	}

	public function test_carry_never_crosses_a_change_of_base(): void {
		$euro = new Snapshot( 'EUR', array( 'USD' => 1.08 ), array( 'USD' => '2026-12-05' ) );

		$this->assertSame( array( 'USD' ), $euro->carry( $this->gbp() )->codes() );
		$this->assertSame( $euro, $euro->carry( null ) );
	}

	public function test_fresh_keeps_rates_within_the_days(): void {
		$now      = (int) strtotime( '2026-12-08 13:00:00 UTC' );
		$snapshot = $this->gbp()->carry( new Snapshot( 'GBP', array( 'CHF' => 1.1 ), array() ) );

		// Dec 4 is four days before Dec 8, Dec 1 seven: both within a week.
		$this->assertSame( array( 'EUR', 'JPY', 'USD' ), $snapshot->fresh( 7, $now )->codes() );

		// A day more and Dec 1 is too old.
		$this->assertSame( array( 'EUR', 'USD' ), $snapshot->fresh( 6, $now )->codes() );
		$this->assertSame( array(), $snapshot->fresh( 3, $now )->codes() );
	}

	public function test_fresh_leaves_out_a_rate_with_no_date(): void {
		$snapshot = new Snapshot( 'GBP', array( 'USD' => 1.27 ), array() );

		$this->assertTrue( $snapshot->fresh( 7 )->is_empty() );
	}

	public function test_fresh_leaves_out_a_rate_dated_in_the_future(): void {
		$now      = (int) strtotime( '2026-12-08 13:00:00 UTC' );
		$snapshot = new Snapshot(
			'GBP',
			array(
				'USD' => 1.27,
				'EUR' => 1.18,
				'JPY' => 192.5,
			),
			array(
				'USD' => '2099-01-01',
				'EUR' => '2026-12-09',
				'JPY' => '2026-12-10',
			)
		);

		// Tomorrow's date is today's somewhere; a later one is a mistake,
		// and would keep its rate for as long as it was wrong by.
		$this->assertSame( array( 'EUR' ), $snapshot->fresh( 7, $now )->codes() );
	}

	public function test_moved_names_rates_that_jumped(): void {
		$today = new Snapshot(
			'GBP',
			array(
				'USD' => 1.27 * 1.19,
				'EUR' => 1.18 * 0.75,
				'JPY' => 192.5 * 1.25,
				'CHF' => 9.0,
			),
			array()
		);

		$moved = $today->moved( $this->gbp() );

		$this->assertSame( array( 'EUR', 'JPY' ), array_keys( $moved ) );
		$this->assertSame( 1.18, $moved['EUR'][0] );
		$this->assertEqualsWithDelta( 0.885, $moved['EUR'][1], 0.0001 );
		$this->assertSame( array( 'EUR', 'JPY', 'USD' ), array_keys( $today->moved( $this->gbp(), 0.1 ) ) );
	}

	public function test_moved_is_nothing_without_a_last_of_the_same_base(): void {
		$euro = new Snapshot( 'EUR', array( 'USD' => 100.0 ), array() );

		$this->assertSame( array(), $euro->moved( null ) );
		$this->assertSame( array(), $euro->moved( new Snapshot( 'GBP', array( 'USD' => 1.0 ), array() ) ) );
	}
}
