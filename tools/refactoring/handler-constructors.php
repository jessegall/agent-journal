<?php

declare(strict_types=1);

/**
 * Lists the command handlers whose constructor is not written as HandlerConstructorTest asks.
 *
 *   php tools/refactoring/handler-constructors.php
 *       prints each such file, and fails when there is one.
 *   php tools/refactoring/handler-constructors.php --apply
 *       writes each constructor so: resolvers first, dividers, short names and doc types.
 */

use Tests\Architecture\Support\HandlerConstructorFormat;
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
    $count = 0;

    foreach ([...phpFiles($root.'app'), ...array_merge(...array_map(phpFiles(...), glob($root.'domain/*/src') ?: []))] as $file) {
        $parsed = ParsedFile::fromPath($file);
        $formatted = HandlerConstructorFormat::formatted($parsed);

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
