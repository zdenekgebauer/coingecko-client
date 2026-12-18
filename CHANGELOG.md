# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-12-16

First release.

### Added

- `Client::getRate()` returns the current or historical rate of a coin in one fiat currency, `Client::getRates()`
  returns several fiat currencies in a single HTTP request.
- Public endpoint without an API key, Demo tier (`x-cg-demo-api-key`) and Pro tier (`pro-api.coingecko.com`,
  `x-cg-pro-api-key`).
- `Currency` enum (`BTC`, `ETH`, `USDC`, `USDT`) and `FiatCurrency` enum (`AUD`, `CAD`, `CHF`, `CZK`, `EUR`, `GBP`,
  `JPY`, `PLN`, `USD`), `Rate` DTO and `Exception`.
- Requires PHP 8.4 or newer and `ext-curl`; tested on PHP 8.4, 8.5 and 8.6.

### Changed

- License changed from WTFPL to MIT.
- Development: CI runs composer-dependency-analyser, ECS, PHPStan and Rector on PHP 8.6 and the Unit tests against
  PHP 8.4, 8.5 and 8.6; PHPStan analyses PHP 8.4 to 8.6 at level max with the strict and deprecation rules,
  Rector applies the `php84` set, Lando runs PHP 8.6.
- Development: requires `codeception/codeception` ^5.4, `phpstan/phpstan` ^2.4, `rector/rector` ^2.9 and
  `symplify/easy-coding-standard` ^13.3; adds Infection (100 % MSI) and composer-dependency-analyser. The Rector
  levels match the maximum of Rector 2.9.6 and the ECS levels the maximum of ECS 13.3.
- Development: the `Integration` suite ran no test — its test is limited to the `lando` environment, which had no
  configuration file, so Codeception filtered it out. `tests/_envs/lando.yml` now defines the environment.
