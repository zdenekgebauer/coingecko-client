<?php

declare(strict_types=1);

namespace Tests\Unit;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use ZdenekGebauer\CoinGeckoClient\Client;
use ZdenekGebauer\CoinGeckoClient\Currency;
use ZdenekGebauer\CoinGeckoClient\Exception;
use ZdenekGebauer\CoinGeckoClient\FiatCurrency;

class ClientTest extends Unit
{
    protected UnitTester $tester;

    public function testConnectionFailed(): void
    {
        $client = new class() extends Client {
            #[\Override]
            protected function curlExec(string $url): string
            {
                throw new Exception('connection failed', 123);
            }
        };

        $this->tester->expectThrowable(
            new Exception('connection failed', 123),
            static function () use ($client): void {
                $client->getRate(Currency::BTC);
            },
        );
    }

    public function testDecodeNonArrayResponse(): void
    {
        $client = $this->clientReturning(self::fixture('not_an_object.json'));

        $this->tester->expectThrowable(
            new Exception('Unexpected response: 123'),
            static function () use ($client): void {
                $client->getRate(Currency::BTC);
            },
        );
    }

    public function testDemoApiKeySendsHeader(): void
    {
        $client = new Client('CG-demo-key');

        $headers = new \ReflectionProperty(Client::class, 'headers')->getValue($client);
        self::assertIsArray($headers);
        self::assertContains('x-cg-demo-api-key: CG-demo-key', $headers);
    }

    public function testGetRateCurrent(): void
    {
        $client = $this->clientReturning(self::fixture('simple_price.json'));

        $rate = $client->getRate(Currency::BTC);
        $this->tester->assertEquals('bitcoin', $rate->coin);
        $this->tester->assertEquals('czk', $rate->fiatCurrency);
        $this->tester->assertSame(1234567.89, $rate->rate);
        $this->tester->assertEquals(
            new \DateTimeImmutable('now', new \DateTimeZone('UTC'))->format('Y-m-d'),
            $rate->date->format('Y-m-d'),
        );
    }

    public function testGetRateHistorical(): void
    {
        $client = $this->clientReturning(self::fixture('history.json'));

        // input carries a time and a non-UTC timezone; result must be midnight UTC of that day
        $date = new \DateTimeImmutable('2023-12-31 15:30', new \DateTimeZone('America/New_York'));
        $rate = $client->getRate(Currency::BTC, FiatCurrency::USD, $date);
        $this->tester->assertEquals('bitcoin', $rate->coin);
        $this->tester->assertEquals('usd', $rate->fiatCurrency);
        $this->tester->assertSame(42000.25, $rate->rate);
        $this->tester->assertSame('2023-12-31 00:00:00', $rate->date->format('Y-m-d H:i:s'));
        $this->tester->assertSame('UTC', $rate->date->getTimezone()->getName());
    }

    public function testGetRateHistoricalMissingDate(): void
    {
        $client = $this->clientReturning(self::fixture('history_no_data.json'));

        $this->tester->expectThrowable(
            new Exception('No exchange rate for bitcoin at 1999-01-01'),
            static function () use ($client): void {
                $client->getRate(Currency::BTC, FiatCurrency::USD, new \DateTimeImmutable('1999-01-01'));
            },
        );
    }

    public function testGetRatesCurrentMultiple(): void
    {
        $fetchCount = 0;
        $client = $this->clientReturning(self::fixture('simple_price.json'), $fetchCount);

        $rates = $client->getRates(Currency::BTC, [FiatCurrency::CZK, FiatCurrency::USD]);

        $this->tester->assertEquals(['czk', 'usd'], array_keys($rates));
        $this->tester->assertSame(1234567.89, $rates['czk']->rate);
        $this->tester->assertSame(54321.12, $rates['usd']->rate);
        $this->tester->assertEquals(1, $fetchCount);
    }

    public function testGetRatesEmptyCurrencies(): void
    {
        $client = new Client();

        $this->tester->expectThrowable(
            new Exception('At least one target currency is required'),
            static function () use ($client): void {
                $client->getRates(Currency::BTC, []);
            },
        );
    }

    public function testGetRateUnknownFiat(): void
    {
        $client = $this->clientReturning(self::fixture('simple_price_usd_only.json'));

        $this->tester->expectThrowable(
            new Exception('Exchange rate of bitcoin in czk not found'),
            static function () use ($client): void {
                $client->getRate(Currency::BTC, FiatCurrency::CZK);
            },
        );
    }

    public function testInvalidResponse(): void
    {
        $client = $this->clientReturning('invalid response');

        $this->tester->expectThrowable(
            new Exception('Cannot parse response: invalid response'),
            static function () use ($client): void {
                $client->getRate(Currency::BTC);
            },
        );
    }

    public function testNullRateIsSkipped(): void
    {
        $client = $this->clientReturning(self::fixture('simple_price_null_rate.json'));

        $this->tester->expectThrowable(
            new Exception('Exchange rate of bitcoin in czk not found'),
            static function () use ($client): void {
                $client->getRate(Currency::BTC, FiatCurrency::CZK);
            },
        );
    }

    public function testProApiKeyRequired(): void
    {
        $this->tester->expectThrowable(
            new Exception('Pro API key required'),
            static function (): void {
                new Client(null, true);
            },
        );
    }

    public function testProApiKeyUsesProHost(): void
    {
        $capturedUrl = '';
        $response = self::fixture('simple_price.json');
        $client = new class($response, $capturedUrl) extends Client {
            public function __construct(private readonly string $response, private string &$capturedUrl)
            {
                parent::__construct('secret-key', true);
            }

            #[\Override]
            protected function curlExec(string $url): string
            {
                $this->capturedUrl .= $url;
                return $this->response;
            }
        };

        $client->getRate(Currency::BTC);
        $this->tester->assertStringStartsWith('https://pro-api.coingecko.com/api/v3/', $capturedUrl);
    }

    public function testRejectsNonFiatCurrency(): void
    {
        $client = new Client();

        $this->tester->expectThrowable(
            new Exception('All target currencies must be instances of FiatCurrency'),
            static function () use ($client): void {
                // @phpstan-ignore-next-line intentionally invalid input
                $client->getRates(Currency::BTC, ['czk']);
            },
        );
    }

    public function testUnknownCoin(): void
    {
        $client = $this->clientReturning(self::fixture('simple_price_unknown_coin.json'));

        $this->tester->expectThrowable(
            new Exception('Unknown currency bitcoin'),
            static function () use ($client): void {
                $client->getRate(Currency::BTC);
            },
        );
    }

    private function clientReturning(string $response, int &$fetchCount = 0): Client
    {
        return new class($response, $fetchCount) extends Client {
            public function __construct(private readonly string $response, private int &$fetchCount)
            {
                parent::__construct();
            }

            #[\Override]
            protected function curlExec(string $url): string
            {
                $this->fetchCount++;
                return $this->response;
            }
        };
    }

    private static function fixture(string $name): string
    {
        $path = codecept_data_dir($name);
        $content = is_string($path) ? file_get_contents($path) : false;
        return $content === false ? '' : $content;
    }
}
