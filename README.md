# CoinGecko Client

Small PHP client for retrieving cryptocurrency exchange rates from the
[CoinGecko API](https://www.coingecko.com/).

API documentation: https://docs.coingecko.com/reference/introduction

## Requirements

- PHP >= 8.5
- `ext-curl`

## Installation

```bash
composer require zdenekgebauer/coingecko-client
```

## Usage

### Current rate

```php
use ZdenekGebauer\CoinGeckoClient\Client;
use ZdenekGebauer\CoinGeckoClient\Currency;
use ZdenekGebauer\CoinGeckoClient\Exception;
use ZdenekGebauer\CoinGeckoClient\FiatCurrency;

$client = new Client();

try {
    $rate = $client->getRate(Currency::BTC, FiatCurrency::CZK);
} catch (Exception) {
    // unknown currency, missing data or failed connection
}

var_dump($rate->coin);       // 'bitcoin'
var_dump($rate->fiatCurrency); // 'czk'
var_dump($rate->rate);       // 1234567.89 (price of 1 BTC in CZK, as a float)
var_dump($rate->date);       // \DateTimeImmutable
```

The target currency defaults to `FiatCurrency::CZK`, so `$client->getRate(Currency::BTC)`
returns the price in CZK.

### Historical rate

Pass a date to get the rate at midnight UTC of that day. If CoinGecko has no data
for the given date (too far in the past or in the future) an `Exception` is thrown.

```php
$rate = $client->getRate(Currency::ETH, FiatCurrency::USD, new \DateTimeImmutable('2023-12-31'));

var_dump($rate->rate); // 42000.25 price of 1 ETH in USD on 2023-12-31
```

### Multiple target currencies in one request

`getRates()` fetches several fiat currencies in a single HTTP call. The result is
keyed by the currency code.

```php
$rates = $client->getRates(Currency::BTC, [FiatCurrency::CZK, FiatCurrency::EUR, FiatCurrency::USD]);

var_dump($rates['czk']->rate);
var_dump($rates['eur']->rate);
var_dump($rates['usd']->rate);
```

`getRates()` also accepts a date as the third argument for historical rates.

### API key and plan

Requests work without an API key but are subject to CoinGecko's public rate limit.
Provide a key to use the Demo or Pro tier. The tier cannot be reliably detected from
the key itself, so the Pro tier is selected explicitly with the second argument.

```php
$client = new Client();                       // public endpoint, no key
$client = new Client('CG-your-demo-key');     // Demo tier (x-cg-demo-api-key)
$client = new Client('CG-your-pro-key', true); // Pro tier (pro-api.coingecko.com)
```

The Pro tier requires a key — passing `true` without one throws an `Exception`.

## Supported values

Both enums are curated subsets and can be extended by adding cases.

- `Currency`: `BTC`, `ETH`, `USDT`, `USDC`
- `FiatCurrency`: `AUD`, `CAD`, `CHF`, `CZK`, `EUR`, `GBP`, `JPY`, `PLN`, `USD`

## Notes

- Rates are returned as `float`, exactly as provided by the CoinGecko API (JSON numbers).
- The client is stateless — every call performs a fresh HTTP request. Caching (with
  its TTL and invalidation policy) is left to the caller. Use `getRates()` to fetch
  several target currencies in a single request.
- Rate limiting (HTTP 429) is surfaced as an `Exception`; retry/backoff is left to
  the caller.

## Known problem

Rates are stored as `float`. For the supported coins quoted in fiat this is fine,
but very small prices — a cheap coin quoted in a strong currency, or the CoinGecko
`precision=full` option — arrive as numbers such as `4.408629720524654e-06`. Two
things can then happen:

- **Display:** converting the float to a string with PHP's default settings yields
  scientific notation and rounds to `precision` significant digits (14 by default),
  e.g. `4.4086297205247E-6`. Format explicitly to avoid it, for example
  `sprintf('%.17g', $rate->rate)` or `number_format(...)`.
- **Precision:** a `float` (IEEE-754 double) holds ~15–17 significant digits, so a
  value with more digits is silently rounded on decode.

This does not affect the currently supported `Currency` values in normal fiat
currencies. If you extend the client with low-value coins and need exact decimals,
consider handling the raw JSON numbers as strings instead.

## Testing

- `Unit` suite — fully offline, uses fixtures.
- `Integration` suite — **calls the live CoinGecko API** over the network; on rate
  limit (HTTP 429) or connection errors the test skips instead of failing.

```bash
vendor/bin/codecept run Unit          # offline
vendor/bin/codecept run Integration   # hits the real API
```

## Licence

Released under the [WTFPL license](copying.txt) http://www.wtfpl.net/about/.
