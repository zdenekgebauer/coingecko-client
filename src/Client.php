<?php

declare(strict_types=1);

namespace ZdenekGebauer\CoinGeckoClient;

use function implode;
use function is_array;
use function is_float;
use function is_int;
use function rawurlencode;
use function sprintf;
use function substr;
use function trim;

class Client
{
    private const string BASE_URL_PRO = 'https://pro-api.coingecko.com/api/v3/';

    private const string BASE_URL_PUBLIC = 'https://api.coingecko.com/api/v3/';

    private const string HEADER_DEMO_KEY = 'x-cg-demo-api-key';

    private const string HEADER_PRO_KEY = 'x-cg-pro-api-key';

    private const string PATH_HISTORY = 'coins/%s/history?date=%s';

    private const string PATH_SIMPLE_PRICE = 'simple/price?ids=%s&vs_currencies=%s';

    private const string USER_AGENT = 'zdenekgebauer/coingecko-client';

    private string $baseUrl;

    /** @var list<string> */
    private array $headers = [];

    public function __construct(?string $apiKey = null, ?bool $isProApiKey = null)
    {
        if ($isProApiKey === true) {
            if ($apiKey === null || $apiKey === '') {
                throw new Exception('Pro API key required');
            }
            $this->baseUrl = self::BASE_URL_PRO;
            $this->headers[] = self::HEADER_PRO_KEY . ': ' . $apiKey;
            return;
        }

        $this->baseUrl = self::BASE_URL_PUBLIC;
        if ($apiKey !== null && $apiKey !== '') {
            $this->headers[] = self::HEADER_DEMO_KEY . ': ' . $apiKey;
        }
    }

    public function getRate(
        Currency $coin,
        FiatCurrency $fiatCurrency = FiatCurrency::CZK,
        ?\DateTimeInterface $date = null,
    ): Rate {
        return $this->getRates($coin, [$fiatCurrency], $date)[$fiatCurrency->value];
    }

    /**
     * @param list<FiatCurrency> $fiatCurrencies
     * @return array<string, Rate> keyed by target currency value ('czk', 'usd', …)
     */
    public function getRates(
        Currency $coin,
        array $fiatCurrencies,
        ?\DateTimeInterface $date = null,
    ): array {
        if ($fiatCurrencies === []) {
            throw new Exception('At least one target currency is required');
        }
        $this->assertFiatCurrencies($fiatCurrencies);

        if ($date instanceof \DateTimeInterface) {
            $rates = $this->fetchHistoricalRates($coin, $date);
        } else {
            $values = [];
            foreach ($fiatCurrencies as $fiatCurrency) {
                $values[$fiatCurrency->value] = $fiatCurrency->value;
            }
            $rates = $this->fetchCurrentRates($coin, implode(',', $values));
        }

        $coinId = $coin->value;
        $result = [];
        foreach ($fiatCurrencies as $fiatCurrency) {
            $key = $fiatCurrency->value;
            if (!isset($rates[$key])) {
                throw new Exception(sprintf('Exchange rate of %s in %s not found', $coinId, $key));
            }
            $result[$key] = $rates[$key];
        }

        return $result;
    }

    protected function curlExec(string $url): string
    {
        $ch = curl_init($url);
        if (!$ch) {
            throw new Exception('cannot open ' . $url);
        }
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_USERAGENT, self::USER_AGENT);
        if ($this->headers !== []) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->headers);
        }
        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $curlErrNo = curl_errno($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);

        if ($curlErrNo > 0) {
            throw new Exception($curlError, $curlErrNo);
        }
        if ($httpCode >= 400) {
            throw new Exception('HTTP error ' . $httpCode, $httpCode);
        }
        return trim((string)$response);
    }

    /**
     * @param array<array-key, mixed> $fiatCurrencies
     *
     * @throws Exception
     */
    private function assertFiatCurrencies(array $fiatCurrencies): void
    {
        foreach ($fiatCurrencies as $fiatCurrency) {
            if (!$fiatCurrency instanceof FiatCurrency) {
                throw new Exception('All target currencies must be instances of FiatCurrency');
            }
        }
    }

    /**
     * @param array<array-key, mixed> $prices
     * @return array<string, Rate>
     */
    private function buildRates(string $coinId, array $prices, \DateTimeImmutable $date): array
    {
        $rates = [];
        foreach ($prices as $fiatCurrency => $value) {
            if (!is_int($value) && !is_float($value)) {
                continue;
            }
            $rates[(string)$fiatCurrency] = new Rate($coinId, (string)$fiatCurrency, $value, $date);
        }
        return $rates;
    }

    /** @return array<array-key, mixed> */
    private function decode(string $response): array
    {
        try {
            $data = json_decode($response, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $jsonException) {
            throw new Exception('Cannot parse response: ' . substr($response, 0, 100), 0, $jsonException);
        }
        if (!is_array($data)) {
            throw new Exception('Unexpected response: ' . substr($response, 0, 100));
        }
        return $data;
    }

    /**
     *
     * @throws Exception
     *
     * @return array<string, Rate>
     */
    private function fetchCurrentRates(Currency $coin, string $fiatCsv): array
    {
        $coinId = $coin->value;
        $url = $this->baseUrl . sprintf(self::PATH_SIMPLE_PRICE, rawurlencode($coinId), rawurlencode($fiatCsv));
        $data = $this->decode($this->curlExec($url));
        $prices = $data[$coinId] ?? null;
        if (!is_array($prices)) {
            throw new Exception('Unknown currency ' . $coinId);
        }
        return $this->buildRates($coinId, $prices, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
    }

    /**
     *
     * @throws Exception
     *
     * @return array<string, Rate>
     */
    private function fetchHistoricalRates(Currency $coin, \DateTimeInterface $date): array
    {
        $coinId = $coin->value;
        $url = $this->baseUrl . sprintf(self::PATH_HISTORY, rawurlencode($coinId), $date->format('d-m-Y'));
        $data = $this->decode($this->curlExec($url));
        $marketData = $data['market_data'] ?? null;
        $prices = is_array($marketData) ? ($marketData['current_price'] ?? null) : null;
        if (!is_array($prices)) {
            throw new Exception(sprintf('No exchange rate for %s at %s', $coinId, $date->format('Y-m-d')));
        }
        $rateDate = new \DateTimeImmutable($date->format('Y-m-d'), new \DateTimeZone('UTC'));
        return $this->buildRates($coinId, $prices, $rateDate);
    }
}
