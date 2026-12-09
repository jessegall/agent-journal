<?php

declare(strict_types=1);

/*
 * Lists each architecture scan that still implements FileScan or DependentFileScan itself instead of extending
 * ArchitectureValidator, which the architecture tester walks once for every rule. --apply switches each class: its
 * implements clause, its generic doc line and its imports change, nothing else.
 *
 *   php tools/refactoring/architecture-validators.php [--apply] [<folder> ...]
 *       the folders default to tests/Architecture/Support.
 *   php tools/refactoring/architecture-validators.php --regex [--apply] [<folder> ...]
 *       lists each validator that calls a preg_ function itself; --apply points each call at the validator base's own
 *       regex helper (preg_match to self::regexMatch and so on), the one way a validator uses a pattern.
 */

const VALIDATOR = 'Tests\\Architecture\\Engine\\ArchitectureValidator';

const SCAN_IMPORTS = [
    'FileScan' => 'Tests\\Support\\ScanCache\\FileScan',
    'DependentFileScan' => 'Tests\\Support\\ScanCache\\DependentFileScan',
];

$root = dirname(__DIR__, 2);
$isApplying = in_array('--apply', $argv, true);
$folders = array_values(array_filter(array_slice($argv, 1), fn (string $argument) => ! str_starts_with($argument, '--')));
$folders = $folders === [] ? ["{$root}/tests/Architecture/Support"] : array_map(fn (string $folder) => absolutePath($root, $folder), $folders);

const REGEX_HELPERS = [
    'preg_match_all' => 'regexMatchAll',
    'preg_match' => 'regexMatch',
    'preg_replace_callback' => 'regexReplaceCallback',
    'preg_replace' => 'regexReplace',
    'preg_split' => 'regexSplit',
    'preg_quote' => 'regexQuote',
    'preg_grep' => 'regexFilter',
];

$isRegexPass = in_array('--regex', $argv, true);
$switched = 0;

foreach ($folders as $folder) {
    foreach (phpFilesIn($folder) as $file) {
        $code = (string) file_get_contents($file);
        $changed = $isRegexPass ? withRegexHelpers($code) : switchedCode($code);

        if ($changed === $code) {
            continue;
        }

        $switched++;
        echo substr($file, strlen($root) + 1).PHP_EOL;

        if ($isApplying) {
            file_put_contents($file, $changed);
        }
    }
}

echo $switched.($isRegexPass ? ' validators calling preg_ ' : ' scans ').($isApplying ? 'switched' : 'to switch; run again with --apply').PHP_EOL;

/**
 * The code with the scan's class extending ArchitectureValidator: a FileScan scan drops the interface, a dependent scan
 * keeps DependentFileScan beside the new base.
 */
function switchedCode(string $code): string
{
    $isDependent = preg_match('/^(?:final |abstract |readonly )*class \w+[^{]*\bimplements\b[^{]*\bDependentFileScan\b/m', $code) === 1;
    $isScan = preg_match('/^(?:final |abstract |readonly )*class \w+[^{]*\bimplements\b[^{]*\bFileScan\b/m', $code) === 1;

    if (! $isDependent && ! $isScan) {
        return $code;
    }

    $code = $isDependent ? switchedDependentScan($code) : switchedFileScan($code);

    return withValidatorImport($code);
}

function switchedFileScan(string $code): string
{
    $code = (string) preg_replace(
        '/^((?:final |abstract |readonly )*class \w+)(?: extends \w+)?\s+implements\s+FileScan\s*,\s*/m',
        '${1} extends ArchitectureValidator implements ',
        $code,
    );
    $code = (string) preg_replace(
        '/^((?:final |abstract |readonly )*class \w+)(?: extends \w+)?\s+implements\s+FileScan\b\s*$/m',
        '${1} extends ArchitectureValidator',
        $code,
    );
    $code = (string) preg_replace('/@implements FileScan</', '@extends ArchitectureValidator<', $code);

    return withoutUnusedImport($code, 'FileScan');
}

function switchedDependentScan(string $code): string
{
    $code = (string) preg_replace(
        '/^((?:final |abstract |readonly )*class \w+)\s+implements\s+/m',
        '${1} extends ArchitectureValidator implements ',
        $code,
        1,
    );

    return (string) preg_replace_callback(
        '/( \* )@implements DependentFileScan<([^>]+)>/',
        fn (array $match) => "{$match[1]}@extends ArchitectureValidator<{$match[2]}>\n{$match[0]}",
        $code,
    );
}

/**
 * The code with the import of the validator base, kept in alphabetical order among the other imports.
 */
function withValidatorImport(string $code): string
{
    $import = 'use '.VALIDATOR.';';

    if (str_contains($code, $import)) {
        return $code;
    }

    preg_match_all('/^use [^;]+;$/m', $code, $imports);
    $lines = [...$imports[0], $import];
    sort($lines);

    if ($imports[0] === []) {
        return (string) preg_replace('/^(namespace [^;]+;\n)/m', "\$1\n{$import}\n", $code, 1);
    }

    $first = $imports[0][0];
    $last = end($imports[0]);
    $start = strpos($code, $first);
    $end = strpos($code, $last) + strlen($last);

    return substr($code, 0, (int) $start).implode("\n", $lines).substr($code, $end);
}

function withoutUnusedImport(string $code, string $name): string
{
    $import = 'use '.SCAN_IMPORTS[$name].";\n";
    $withoutImport = str_replace($import, '', $code);
    $isStillNamed = preg_match('/\b'.$name.'\b/', $withoutImport) === 1;

    return $isStillNamed ? $code : $withoutImport;
}

/**
 * @return list<string>
 */
function phpFilesIn(string $folder): array
{
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));
    $paths = [];

    foreach ($files as $file) {
        if ($file->getExtension() === 'php') {
            $paths[] = $file->getPathname();
        }
    }

    sort($paths);

    return $paths;
}

function absolutePath(string $root, string $folder): string
{
    return str_starts_with($folder, '/') ? $folder : "{$root}/{$folder}";
}

/**
 * The code of a validator with each preg_ call pointed at the validator base's own regex method; other classes stay
 * as they are.
 */
function withRegexHelpers(string $code): string
{
    $isValidator = preg_match('/^(?:final |abstract |readonly )*class \w+ extends ArchitectureValidator\b/m', $code) === 1;

    if (! $isValidator) {
        return $code;
    }

    foreach (REGEX_HELPERS as $function => $regexMethod) {
        $code = (string) preg_replace('/(?<![\w\\\\>:$\'"])\\\\?'.$function.'\(/', "self::{$regexMethod}(", $code);
    }

    return $code;
}
