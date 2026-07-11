<?php

declare(strict_types=1);

namespace Tests\Integration;

use Codeception\Test\Unit;
use ZdenekGebauer\CoinGeckoClient\Client;
use ZdenekGebauer\CoinGeckoClient\Currency;
use ZdenekGebauer\CoinGeckoClient\Exception;
use ZdenekGebauer\CoinGeckoClient\FiatCurrency;

/**
 * Live tests against the real CoinGecko API
 */
class ClientTest extends Unit
{
    /** @env lando */
    public function testGetRatesSingleRequest(): void
    {
        try {
            $rates = new Client()->getRates(Currency::BTC, [FiatCurrency::CZK, FiatCurrency::USD]);
        } catch (Exception $exception) {
            self::markTestSkipped('Live API unavailable: ' . $exception->getMessage());
            return;
        }

        self::assertSame(['czk', 'usd'], array_keys($rates));
        self::assertSame('bitcoin', $rates['czk']->coin);
        self::assertGreaterThan(0, $rates['czk']->rate);
        self::assertGreaterThan(0, $rates['usd']->rate);
    }
}
