<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths(
        [
            __DIR__ . '/src',
            __DIR__ . '/tests',
        ]
    )
    ->withPhpSets(php84: true)
    ->withPHPStanConfigs([__DIR__ . '/build/phpstan.neon'])
    ->withTypeCoverageLevel(64)
    ->withTypeCoverageDocblockLevel(16)
    ->withDeadCodeLevel(69)
    ->withCodeQualityLevel(65)
    ->withPreparedSets(codingStyle: true, privatization: true)
    ->withSkip(
        [
            __DIR__ . '/tests/Support/_generated',
            __DIR__ . '/vendor',
        ]
    )
    ->withImportNames(importShortClasses: false)
    ->withParallel()
    ->withCache(
        cacheDirectory: __DIR__ . '/build/cache/rector',
    )
    ->withRealPathReporting();
