<?php

declare(strict_types=1);

namespace ZdenekGebauer\CoinGeckoClient;

readonly class Rate
{
    public function __construct(
        public string $coin,
        public string $fiatCurrency,
        public float $rate,
        public \DateTimeImmutable $date,
    ) {
    }
}
