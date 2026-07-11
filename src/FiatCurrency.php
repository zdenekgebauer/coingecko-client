<?php

declare(strict_types=1);

namespace ZdenekGebauer\CoinGeckoClient;

/**
 * Supported fiat target currencies. Value = lowercase code expected by the API.
 *
 * @see https://api.coingecko.com/api/v3/simple/supported_vs_currencies
 */
enum FiatCurrency: string
{
    case AUD = 'aud';
    case CAD = 'cad';
    case CHF = 'chf';
    case CZK = 'czk';
    case EUR = 'eur';
    case GBP = 'gbp';
    case JPY = 'jpy';
    case PLN = 'pln';
    case USD = 'usd';
}
