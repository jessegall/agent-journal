<?php

declare(strict_types=1);

/**
 * Lists the calls nested the ways NestedCallsTest refuses, through the same scan: a row read passed straight into another
 * call, a call on a row read in the same expression, and a null-safe call on another call's result.
 *
 *   php tools/refactoring/nested-calls.php app domain
 *       prints "file:line<TAB>..." for each such nesting, and fails while there is one.
 */

use Tests\Architecture\Support\NestedCallScan;
use Tests\Architecture\Support\ParsedFile;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';
require_once __DIR__.'/models.php';

main(array_slice($argv, 1));

/**
 * @param  list<string>  $paths
 */
function main(array $paths): void
{
    $scan = new NestedCallScan();
    $faults = [];

    foreach ($paths as $path) {
        foreach (phpFiles($path) as $file) {
            if (preg_match('#(^|/)domain/[^/]+/tests/#', $file) === 1) {
                continue;
            }

            foreach ($scan->findingsIn(ParsedFile::fromPath($file)) as $finding) {
                $faults[] = "{$file}:{$finding['line']}\t{$finding['fault']}";
            }
        }
    }

    echo implode('', array_map(fn (string $fault) => $fault."\n", $faults));
    exit($faults === [] ? 0 : 1);
}
