<?php

declare(strict_types=1);

namespace ZdenekGebauer\CoinGeckoClient;

/**
 * Supported cryptocurrencies. Case = symbol, value = CoinGecko coin id.
 *
 * @see https://api.coingecko.com/api/v3/coins/list
 */
enum Currency: string
{
    case BTC = 'bitcoin';
    case ETH = 'ethereum';
    case USDC = 'usd-coin';
    case USDT = 'tether';
}
