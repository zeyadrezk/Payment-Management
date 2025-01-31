<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\TypeDeclaration\Rector\StmtsAwareInterface\DeclareStrictTypesRector;
use RectorLaravel\Set\LaravelSetList;
use RectorLaravel\Set\LaravelSetProvider;

return RectorConfig::configure()
    ->withParallel()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/routes',
        __DIR__.'/tests',
    ])
    ->withRules([
        DeclareStrictTypesRector::class,
    ])
    ->withPreparedSets(
        codeQuality: true,
        typeDeclarations: true,
        typeDeclarationDocblocks: true,
        privatization: true,
        earlyReturn: true
    )
    ->withImportNames()
    ->withSetProviders(LaravelSetProvider::class)
    ->withSets([
        LaravelSetList::LARAVEL_TYPE_DECLARATIONS,
    ])
    ->withComposerBased(laravel: true)
    ->withSkip([
        DeclareStrictTypesRector::class => [
            __DIR__.'/storage',
            __DIR__.'/bootstrap/cache',
            __DIR__.'/database/migrations',
            __DIR__.'/config',
        ],
    ]);
