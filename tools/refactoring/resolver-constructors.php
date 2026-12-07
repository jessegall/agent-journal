<?php

declare(strict_types=1);

/**
 * Lists the classes that inject model resolvers and whose constructor is not written as ResolverConstructorTest asks.
 *
 *   php tools/refactoring/resolver-constructors.php
 *       prints each such file, and fails when there is one.
 *   php tools/refactoring/resolver-constructors.php --apply
 *       writes each constructor, loads single relationships with the resolver, and spaces each yield.
 *   php tools/refactoring/resolver-constructors.php --apply --relationships-only
 *       writes only files where a relationship read moves into Load.
 */

use Tests\Architecture\Support\HandlerStepSpacing;
use Tests\Architecture\Support\ResolverConstructorFormat;
use Tests\Architecture\Support\ResolverRelationshipLayout;
use Tests\Architecture\Support\YieldedCommandLayout;
use Tests\Architecture\Support\YieldSpacing;
use Tests\Support\ScanCache\ParsedFile;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';
require_once __DIR__.'/models.php';

main(array_slice($argv, 1));

/**
 * @param  list<string>  $arguments
 */
function main(array $arguments): void
{
    $root = dirname(__DIR__, 2).'/';
    $isApplied = in_array('--apply', $arguments, true);
    $relationshipsOnly = in_array('--relationships-only', $arguments, true);
    $count = 0;

    foreach ([
        ...phpFiles($root.'app'),
        ...array_merge(...array_map(phpFiles(...), glob($root.'domain/*/src') ?: [])),
    ] as $file) {
        $parsed = ParsedFile::fromPath($file);
        $withRelationships = ResolverRelationshipLayout::loaded($parsed);

        if ($relationshipsOnly && $withRelationships === $parsed->code) {
            continue;
        }

        $loaded = ParsedFile::fromCode($file, $withRelationships);
        $laidOut = YieldedCommandLayout::wrapped(ResolverConstructorFormat::formatted($loaded));
        $spaced = YieldSpacing::spaced($laidOut);
        $formatted = HandlerStepSpacing::formatted(ParsedFile::fromCode($file, $spaced));

        if ($formatted === $parsed->code) {
            continue;
        }

        $count++;
        echo substr($file, strlen($root))."\n";

        if ($isApplied) {
            file_put_contents($file, $formatted);
        }
    }

    echo $count.($isApplied ? " constructors written\n" : " constructors to write\n");

    exit($count > 0 && ! $isApplied ? 1 : 0);
}
