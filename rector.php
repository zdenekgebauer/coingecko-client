<?php

declare(strict_types=1);

use Rector\CodingStyle\Rector\ClassConst\RemoveFinalFromConstRector;
use Rector\CodingStyle\Rector\Encapsed\EncapsedStringsToSprintfRector;
use Rector\CodingStyle\Rector\ClassMethod\NewlineBeforeNewAssignSetRector;
use Rector\CodingStyle\Rector\Stmt\NewlineAfterStatementRector;
use Rector\Config\RectorConfig;
use Rector\EarlyReturn\Rector\If_\ChangeOrIfContinueToMultiContinueRector;

return RectorConfig::configure()
    ->withPaths(
        [
            __DIR__ . '/src',
            __DIR__ . '/tests',
        ]
    )
    ->withPhpSets(php85: true)
    ->withPHPStanConfigs([__DIR__ . '/build/phpstan.neon'])
    ->withTypeCoverageLevel(10)
    ->withDeadCodeLevel(10)
    ->withCodeQualityLevel(10)
    ->withPreparedSets(codingStyle: true, privatization: true, instanceOf: true, earlyReturn: true)
    ->withSkip(
        [
            ChangeOrIfContinueToMultiContinueRector::class,
            EncapsedStringsToSprintfRector::class,
            NewlineAfterStatementRector::class,
            NewlineBeforeNewAssignSetRector::class,
            RemoveFinalFromConstRector::class,
            __DIR__ . '/tests/Support/_generated',
            __DIR__ . '/vendor',
        ]
    )
    ->withImportNames(
        importShortClasses: false,
        removeUnusedImports: true,
    )
    ->withParallel()
    ->withCache(
        cacheDirectory: __DIR__ . '/build/cache/rector',
    )
    ->withRealPathReporting();
