<?php

declare(strict_types=1);

/*
 * Lists each architecture rule file that searches a tree with its own NodeFinder, which walks the whole tree again on
 * every search. --apply points each search at NodeIndex (new NodeFinder()->find(...) becomes NodeIndex::find(...)),
 * drops a finder kept in a local or passed on as an argument, and fixes the imports.
 *
 *   php tools/refactoring/node-index-searches.php [--apply] [<folder> ...]
 *       the folders default to tests/Architecture/Support and tests/Architecture/Validators.
 */

const SEARCHES = 'find|findFirst|findInstanceOf|findFirstInstanceOf';

const FINDER_IMPORT = "use PhpParser\\NodeFinder;\n";

const INDEX_IMPORT = 'use Tests\\Support\\ScanCache\\NodeIndex;';

$root = dirname(__DIR__, 2);
$isApplying = in_array('--apply', $argv, true);
$folders = array_values(array_filter(array_slice($argv, 1), fn (string $argument) => ! str_starts_with($argument, '--')));
$folders = $folders === [] ? ["{$root}/tests/Architecture/Support", "{$root}/tests/Architecture/Validators"] : $folders;
$changedFiles = 0;

foreach ($folders as $folder) {
    foreach (glob("{$folder}/*.php") ?: [] as $file) {
        $code = (string) file_get_contents($file);
        $changed = withIndexedSearches($code);

        if ($changed === $code) {
            continue;
        }

        $changedFiles++;
        echo substr($file, strlen($root) + 1).PHP_EOL;

        if ($isApplying) {
            file_put_contents($file, $changed);
        }
    }
}

echo "{$changedFiles} files ".($isApplying ? 'switched to NodeIndex' : 'to switch; run again with --apply').PHP_EOL;

/**
 * The code with every NodeFinder search answered by NodeIndex.
 */
function withIndexedSearches(string $code): string
{
    $code = (string) preg_replace('/(?:\(new NodeFinder\(\)\)|new NodeFinder\(\))->('.SEARCHES.')\(/', 'NodeIndex::$1(', $code);
    $code = (string) preg_replace('/\$finder->('.SEARCHES.')\(/', 'NodeIndex::$1(', $code);
    $code = (string) preg_replace('/^[ \t]*\$finder = new NodeFinder\(\);\n(?:[ \t]*\n)?/m', '', $code);
    $code = (string) preg_replace('/,\s*NodeFinder \$finder\b/', '', $code);
    $code = (string) preg_replace('/\bNodeFinder \$finder,\s*/', '', $code);
    $code = (string) preg_replace('/,\s*\$finder\b(?=[,)])/', '', $code);
    $code = (string) preg_replace('/\(\$finder,\s*/', '(', $code);

    if (! str_contains($code, 'NodeIndex::')) {
        return $code;
    }

    $isFinderNamed = preg_match('/\bNodeFinder\b/', str_replace(FINDER_IMPORT, '', $code)) === 1;

    if (! $isFinderNamed) {
        $code = str_replace(FINDER_IMPORT, '', $code);
    }

    return withImport($code, INDEX_IMPORT);
}

/**
 * The code with the import added among the others, kept in alphabetical order.
 */
function withImport(string $code, string $import): string
{
    if (str_contains($code, $import)) {
        return $code;
    }

    preg_match_all('/^use [^;]+;$/m', $code, $imports);

    if ($imports[0] === []) {
        return (string) preg_replace('/^(namespace [^;]+;\n)/m', "\$1\n{$import}\n", $code, 1);
    }

    $lines = [...$imports[0], $import];
    sort($lines);
    $first = $imports[0][0];
    $last = end($imports[0]);
    $start = (int) strpos($code, $first);
    $end = (int) strpos($code, $last) + strlen($last);

    return substr($code, 0, $start).implode("\n", $lines).substr($code, $end);
}
