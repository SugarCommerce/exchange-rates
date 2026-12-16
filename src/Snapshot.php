<?php
/**
 * Snapshot
 *
 * @package   SugarCommerce\ExchangeRates
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\ExchangeRates;

/**
 * What one base currency was worth in others, and when each was last known.
 *
 * A rate is "1 base = rate × code": with a GBP base, `USD => 1.27` is one
 * pound buying a dollar and twenty-seven cents. Each rate keeps its own
 * date, because a snapshot is put together from more than one answer -- the
 * day's from one source, a gap filled from another, a currency nobody
 * answered for carried forward from yesterday -- and a rate a week old has
 * to be told from one that is today's.
 *
 * Immutable: every method that changes something returns a new snapshot.
 *
 * @since 1.0.0
 */
final readonly class Snapshot {

	/**
	 * The base currency, an upper-case ISO 4217 code.
	 *
	 * @var string
	 */
	public string $base;

	/**
	 * Each rate from the base, by upper-case code.
	 *
	 * @var array<string, float>
	 */
	public array $rates;

	/**
	 * Each rate's own date, `Y-m-d`, by code.
	 *
	 * @var array<string, string>
	 */
	public array $dates;

	/**
	 * Where the rates came from, for a person to read.
	 *
	 * @var string
	 */
	public string $source;

	/**
	 * Build a snapshot.
	 *
	 * Codes are upper-cased; a code that is not three letters, the base
	 * itself, and a rate that is not a positive number are left out. A
	 * date that is not `Y-m-d` is no date.
	 *
	 * @since 1.0.0
	 *
	 * @param string $base   The base currency.
	 * @param array  $rates  Code => rate.
	 * @param array  $dates  Code => `Y-m-d`.
	 * @param string $source Where they came from.
	 */
	public function __construct( string $base, array $rates, array $dates, string $source = '' ) {
		$this->base   = self::code( $base );
		$this->source = $source;

		$clean = array();
		$when  = array();

		foreach ( $rates as $code => $rate ) {
			$code = self::code( (string) $code );

			if ( '' === $code || $code === $this->base || ! is_numeric( $rate ) || (float) $rate <= 0 || ! is_finite( (float) $rate ) ) {
				continue;
			}

			$clean[ $code ] = (float) $rate;
			$date           = (string) ( $dates[ $code ] ?? $dates[ strtolower( $code ) ] ?? '' );

			if ( self::is_date( $date ) ) {
				$when[ $code ] = $date;
			}
		}

		ksort( $clean );
		ksort( $when );

		$this->rates = $clean;
		$this->dates = $when;
	}

	/**
	 * A snapshot from what to_array() wrote.
	 *
	 * A rate with no date of its own takes the snapshot's `date`.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $data What was stored.
	 *
	 * @return Snapshot|null Null when it is not a snapshot: no base, or no
	 *                       list of rates.
	 */
	public static function from_array( mixed $data ): ?Snapshot {
		if ( ! is_array( $data ) || ! is_string( $data['base'] ?? null ) || ! is_array( $data['rates'] ?? null ) ) {
			return null;
		}

		$base = self::code( $data['base'] );

		if ( '' === $base ) {
			return null;
		}

		$dates   = is_array( $data['dates'] ?? null ) ? $data['dates'] : array();
		$default = is_string( $data['date'] ?? null ) ? $data['date'] : '';

		foreach ( array_keys( $data['rates'] ) as $code ) {
			$code = self::code( (string) $code );

			if ( '' !== $code && ! isset( $dates[ $code ] ) && '' !== $default ) {
				$dates[ $code ] = $default;
			}
		}

		return new self( $base, $data['rates'], $dates, is_string( $data['source'] ?? null ) ? $data['source'] : '' );
	}

	/**
	 * The snapshot as plain data, to store.
	 *
	 * @since 1.0.0
	 *
	 * @return array{base: string, date: string, rates: array<string, float>, dates: array<string, string>, source: string}
	 */
	public function to_array(): array {
		return array(
			'base'   => $this->base,
			'date'   => $this->date(),
			'rates'  => $this->rates,
			'dates'  => $this->dates,
			'source' => $this->source,
		);
	}

	/**
	 * The newest of the rates' dates.
	 *
	 * @since 1.0.0
	 *
	 * @return string `Y-m-d`, or '' with none.
	 */
	public function date(): string {
		return array() === $this->dates ? '' : (string) max( $this->dates );
	}

	/**
	 * One currency's rate from the base.
	 *
	 * @since 1.0.0
	 *
	 * @param string $code An ISO 4217 code, any case.
	 *
	 * @return float|null 1.0 for the base itself; null for a code it lacks.
	 */
	public function rate( string $code ): ?float {
		$code = self::code( $code );

		if ( '' !== $code && $code === $this->base ) {
			return 1.0;
		}

		return $this->rates[ $code ] ?? null;
	}

	/**
	 * The codes it has a rate for, the base aside.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public function codes(): array {
		return array_keys( $this->rates );
	}

	/**
	 * Whether it has no rates at all.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function is_empty(): bool {
		return array() === $this->rates;
	}

	/**
	 * Only these currencies.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $codes ISO 4217 codes, any case.
	 *
	 * @return Snapshot
	 */
	public function only( array $codes ): Snapshot {
		$keep = array_flip( self::codes_of( $codes ) );

		return new self( $this->base, array_intersect_key( $this->rates, $keep ), $this->dates, $this->source );
	}

	/**
	 * All but these currencies.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $codes ISO 4217 codes, any case.
	 *
	 * @return Snapshot
	 */
	public function without( array $codes ): Snapshot {
		$drop = array_flip( self::codes_of( $codes ) );

		return new self( $this->base, array_diff_key( $this->rates, $drop ), $this->dates, $this->source );
	}

	/**
	 * This snapshot, with every rate it lacks taken from an older one.
	 *
	 * Each carried rate keeps the older snapshot's date for it, so how old
	 * it is stays known. Nothing is carried across a change of base: a rate
	 * from pounds is no rate from euros.
	 *
	 * @since 1.0.0
	 *
	 * @param Snapshot|null $last The last good snapshot.
	 *
	 * @return Snapshot
	 */
	public function carry( ?Snapshot $last ): Snapshot {
		if ( null === $last || $last->base !== $this->base ) {
			return $this;
		}

		$missing = array_diff_key( $last->rates, $this->rates );

		if ( array() === $missing ) {
			return $this;
		}

		return new self(
			$this->base,
			$this->rates + $missing,
			$this->dates + array_intersect_key( $last->dates, $missing ),
			$this->source
		);
	}

	/**
	 * Only the rates no older than a number of days.
	 *
	 * Days are counted on UTC calendar dates: a rate dated yesterday is a
	 * day old all of today. A rate with no date is never fresh, nor is one
	 * dated after tomorrow: a date that wrong would keep it for ever.
	 *
	 * @since 1.0.0
	 *
	 * @param int      $days The oldest a rate may be, in days.
	 * @param int|null $now  The moment to count from, a timestamp; now when null.
	 *
	 * @return Snapshot
	 */
	public function fresh( int $days, ?int $now = null ): Snapshot {
		$today  = gmdate( 'Y-m-d', $now ?? time() );
		$oldest = gmdate( 'Y-m-d', (int) strtotime( $today . ' 00:00:00 UTC' ) - max( 0, $days ) * 86400 );
		$newest = gmdate( 'Y-m-d', (int) strtotime( $today . ' 00:00:00 UTC' ) + 86400 );
		$keep   = array();

		foreach ( $this->rates as $code => $rate ) {
			if ( isset( $this->dates[ $code ] ) && $this->dates[ $code ] >= $oldest && $this->dates[ $code ] <= $newest ) {
				$keep[ $code ] = $rate;
			}
		}

		return new self( $this->base, $keep, $this->dates, $this->source );
	}

	/**
	 * The rates that moved further than they should have since the last.
	 *
	 * A currency does not lose a fifth of its value overnight often; a
	 * source that has misread or mis-scaled one does it more often than
	 * that. What moved by more than `$limit` -- as a share of the last rate
	 * -- is worth setting aside and saying so.
	 *
	 * @since 1.0.0
	 *
	 * @param Snapshot|null $last  The last good snapshot.
	 * @param float         $limit The largest move allowed, as a fraction: 0.2 is 20%.
	 *
	 * @return array<string, array{0: float, 1: float}> Code => [ the last rate, this one ].
	 */
	public function moved( ?Snapshot $last, float $limit = 0.2 ): array {
		if ( null === $last || $last->base !== $this->base ) {
			return array();
		}

		$moved = array();

		foreach ( $this->rates as $code => $rate ) {
			$was = $last->rates[ $code ] ?? null;

			if ( null !== $was && abs( $rate - $was ) / $was > $limit ) {
				$moved[ $code ] = array( $was, $rate );
			}
		}

		return $moved;
	}

	/**
	 * A currency code in its one spelling.
	 *
	 * @param string $code Any case, any surrounding space.
	 *
	 * @return string Three upper-case letters, or '' for anything else.
	 * @since 1.0.0
	 */
	private static function code( string $code ): string {
		$code = strtoupper( trim( $code ) );

		return 1 === preg_match( '/^[A-Z]{3}$/', $code ) ? $code : '';
	}

	/**
	 * Codes in their one spelling, the bad ones left out.
	 *
	 * @param array $codes Codes.
	 *
	 * @return string[]
	 * @since 1.0.0
	 */
	private static function codes_of( array $codes ): array {
		return array_values( array_filter( array_map( static fn( $code ): string => self::code( (string) $code ), $codes ) ) );
	}

	/**
	 * Whether a value is a `Y-m-d` date.
	 *
	 * @param string $date The value.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	private static function is_date( string $date ): bool {
		return 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date );
	}
}
