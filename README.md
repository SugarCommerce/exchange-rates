# Exchange Rates

Fetch the day's exchange rates on the server, from free sources with no key,
and keep them as one snapshot that knows how old each rate is.

## What it does

A shop that shows prices in a visitor's own currency needs a rate for each
currency, once a day, without every visitor's browser calling somebody
else's server. This asks for them from WordPress: the free
[`@fawazahmed0/currency-api`](https://github.com/fawazahmed0/exchange-api)
dataset on jsDelivr, its own mirror on Cloudflare Pages when jsDelivr fails,
and the European Central Bank's reference rates for whatever is still
missing -- or a paid API of your own, in front of or behind them.

What comes back is a `Snapshot`: a base currency, a rate for each other
currency from it, and each rate's own date. A snapshot carries yesterday's
rates forward for a currency nobody answered for today, leaves out rates too
old to show, and names any rate that moved further overnight than a currency
plausibly does -- so a source that misreads one is set aside rather than
believed.

The logic of the free source is `@arraypress/exchange-rates`' `fetchRates()`,
in PHP: the same two endpoints, in the same order, rounded the same way.

## Features

* The day's rates for any base the dataset carries -- 200 and more fiat currencies
* ISO 4217's 155 active currencies, to ask for every real currency and nothing else
* jsDelivr first, the dataset's Cloudflare Pages mirror second, as its README asks
* The European Central Bank's reference rates for about thirty currencies, crossed to your base
* Each later source asked only for what the ones before it did not have
* A provider of your own -- a paid API -- with one interface
* Each rate's date kept, last good rates carried forward, stale ones left out
* Rates that jumped more than a fifth in a day named, to set aside

## Installation

```bash
composer require sugarcommerce/exchange-rates
```

## Quick start

Fetch today's rates once a day, keep the last good ones for anything that
did not come back, and set aside a rate that jumped:

```php
use SugarCommerce\ExchangeRates\Providers\CurrencyApi;
use SugarCommerce\ExchangeRates\Providers\Ecb;
use SugarCommerce\ExchangeRates\Rates;
use SugarCommerce\ExchangeRates\Snapshot;

$last  = Snapshot::from_array( get_option( 'myshop_rates' ) );
$today = Rates::fetch( 'GBP', [ 'USD', 'EUR', 'JPY' ], [ new CurrencyApi(), new Ecb() ] );

if ( is_wp_error( $today ) ) {
	return; // Keep yesterday's.
}

$jumped = $today->moved( $last, 0.2 );           // [ 'JPY' => [ 192.5, 251.0 ] ]
$today  = $today->without( array_keys( $jumped ) )->carry( $last );

update_option( 'myshop_rates', $today->to_array(), false );

// When showing prices: only rates from the last week.
$shown = $today->fresh( 7 );
$shown->rate( 'USD' );                           // 1.2744, or null
```

## The snapshot

```php
$snapshot->base;              // 'GBP'
$snapshot->rates;             // [ 'EUR' => 1.1576, 'USD' => 1.2744 ] -- 1 GBP = rate × code
$snapshot->dates;             // [ 'EUR' => '2026-12-04', 'USD' => '2026-12-04' ]
$snapshot->source;            // 'currency-api (jsDelivr) + European Central Bank'
$snapshot->date();            // the newest date
$snapshot->rate( 'usd' );     // 1.2744; 1.0 for the base; null for a code it lacks
$snapshot->codes();           // [ 'EUR', 'USD' ]
$snapshot->only( [ 'USD' ] ); // and without()
$snapshot->carry( $last );    // with every rate it lacks from $last, at $last's dates
$snapshot->fresh( 7 );        // only rates dated in the last seven days (UTC)
$snapshot->moved( $last );    // what moved more than 20% since $last
$snapshot->to_array();        // to store; Snapshot::from_array() reads it back
```

A snapshot is immutable; each of those returns a new one. Codes are
upper-cased, and a code that is not three letters, the base itself and a
rate that is not a positive number are left out wherever a snapshot is made.
`from_array()` gives null for anything that is not one, so a corrupted
option reads as "no rates", never as a fatal error.

## Every currency

The free dataset carries more than currencies: crypto coins, precious
metals and money long withdrawn (the franc, the mark). `Iso4217` is the
money people are paid in today -- ISO 4217's 155 active currencies, without
the funds, metals and testing codes -- each with an English name and the
country whose flag stands for it. Ask for those when "every currency" is
meant; one file answers for all of them:

```php
use SugarCommerce\ExchangeRates\Iso4217;

$all = Rates::fetch( 'GBP', Iso4217::codes(), [ new CurrencyApi(), new Ecb() ] );

Iso4217::has( 'BTC' );          // false
Iso4217::only( [ 'usd', 'xau' ] ); // [ 'USD' ]
Iso4217::name( 'BRL' );         // 'Brazilian Real' -- for a fallback; show the visitor's own language where you can
Iso4217::country( 'EUR' );      // 'EU': the flag; a shared currency is flagged by one of its countries
Iso4217::issued_by( 'IR' );     // 'IRR'
```

## The providers

| Class | What | Base |
|---|---|---|
| `Providers\CurrencyApi` | `@fawazahmed0/currency-api`: `ENDPOINTS`, jsDelivr then Cloudflare Pages | any it carries |
| `Providers\Ecb` | the ECB's `eurofxref-daily.xml` (`URL`), published each working day | the euro and the thirty or so it publishes, through the euro |

Neither has a key or caches by default: the caller keeps the snapshot. Both
take sugarcommerce/network's Service settings (`cache`, `cache_ttl`,
`failure_ttl`) as their one argument. Errors are `WP_Error`s whose codes
start with the provider's id: `currency_api_unavailable`, `ecb_base_not_covered`.

A source of your own implements `Provider`: `get_id()`, `get_name()` and
`fetch( $base, $codes ): Snapshot|WP_Error`, returning what it has of the
codes asked for. Put it first to prefer it, or last to fill gaps:

```php
final class OpenExchangeRates implements Provider {
	public function get_id(): string { return 'oxr'; }
	public function get_name(): string { return 'Open Exchange Rates'; }

	public function fetch( string $base, array $codes ): Snapshot|WP_Error {
		// ... ask it, then:
		return new Snapshot( $base, $rates, array_fill_keys( array_keys( $rates ), gmdate( 'Y-m-d' ) ), 'Open Exchange Rates' );
	}
}

Rates::fetch( 'GBP', $codes, [ new OpenExchangeRates(), new CurrencyApi(), new Ecb() ] );
```

`Rates::fetch()` asks the first provider for every code, each one after it
only for the codes still missing, and stops when none are. A provider that
fails, or answers for another base, is passed over. It returns what came
back even when it is not everything, and an `exchange_rates_failed` error,
listing each provider's own, only when nothing did. `Rates::round()` is the
rounding: four decimal places, and four significant digits below one, so a
weak currency's rate is not rounded to nothing.

## What is sent where

Each request is a plain GET of a public file, from the server, with a
generic user agent and no cookies. Nothing about the shop, its visitors or
its orders is sent.

* `https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/{base}.min.json` -- jsDelivr ([privacy policy](https://www.jsdelivr.com/terms/privacy-policy-jsdelivr-net))
* `https://latest.currency-api.pages.dev/v1/currencies/{base}.min.json` -- Cloudflare Pages ([privacy policy](https://www.cloudflare.com/privacypolicy/)), only when jsDelivr fails
* `https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml` -- the European Central Bank ([privacy statement](https://www.ecb.europa.eu/home/disclaimer/privacy/html/index.en.html)), for what is still missing

A plugin using this should say so to its users, and when.

## Layout

* `src/Snapshot.php`: the rates, their dates, and everything done with them.
* `src/Rates.php`: asking providers in turn, and the rounding.
* `src/Iso4217.php`: the active currencies, their names and flags.
* `src/Provider.php` and `src/Providers/`: the interface, the two free
  sources, and `Source`, the keyless GET they share.

## Security

* Every address is a fixed HTTPS URL; the only part that varies is the base, which must be three letters before anything is asked
* Every request has a ten-second timeout and follows at most two redirects, sends no cookies and names nothing about the site
* The ECB's XML is read tag by tag with patterns, never loaded as a document, so no entity or external reference in it is ever resolved
* An answer is read field by field as its type: a malformed or hostile file is no rates, never a fatal error, and a rate that is not a positive finite number is dropped
* A stored snapshot is read back the same way, so a corrupted option is no rates
* A rate that moved more than a set share since the last good one can be named and set aside before it is shown

## Requirements

* PHP 8.3 or later
* WordPress 7.1 or later
* sugarcommerce/network (and through it sugarcommerce/plugin)

## License

GPL-2.0-or-later
