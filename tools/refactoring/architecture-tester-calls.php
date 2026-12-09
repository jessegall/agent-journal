<?php

declare(strict_types=1);

/*
 * Lists each architecture test or rule call that asks ScanCache for a validator's findings on its own, such as
 * ScanCache::findingsInFolders(new NamedIfScan(), $folders). --apply makes each call read the tester's one walk,
 * ArchitectureTester::findingsInFolders(NamedIfScan::class, $folders), and writes the tester's FACT_SCANS list.
 *
 *   php tools/refactoring/architecture-tester-calls.php [--apply]
 */

/**
 * Scans whose facts are as big as a catalogue of the project: their tests read them on their own, outside the walk.
 */
const CATALOGUE_SCANS = ['IdentifierScan', 'StringLiteralScan', 'TextMentionScan', 'CallScan', 'NamesUsed'];

$root = dirname(__DIR__, 2);
$isApplying = in_array('--apply', $argv, true);
$validators = validatorClassesIn("{$root}/tests/Architecture/Support");
$registered = [];
$rewritten = 0;

$files = [...(glob("{$root}/tests/Architecture/*Test.php") ?: []), ...(glob("{$root}/tests/Architecture/Support/*.php") ?: [])];

foreach ($files as $file) {
    $code = (string) file_get_contents($file);
    $calls = 0;
    $changed = preg_replace_callback(
        '/ScanCache::(findings|findingsInFolders|findingsByFile)\(\s*new (\w+)\(\)\s*,/',
        function (array $match) use ($validators, &$registered, &$calls): string {
            if (! isset($validators[$match[2]])) {
                return $match[0];
            }

            if (! in_array($match[2], CATALOGUE_SCANS, true)) {
                $registered[$validators[$match[2]]] = true;
            }

            $calls++;

            return "ArchitectureTester::{$match[1]}({$match[2]}::class,";
        },
        $code,
    );

    // A configured scan, built with settings of its own, is handed to the tester as it is.
    $changed = preg_replace_callback(
        '/ScanCache::(findings|findingsInFolders|findingsByFile)\(/',
        function (array $match) use (&$calls): string {
            $calls++;

            return "ArchitectureTester::{$match[1]}(";
        },
        (string) $changed,
    );

    if ($calls === 0) {
        continue;
    }

    $rewritten += $calls;
    echo substr($file, strlen($root) + 1)." {$calls}".PHP_EOL;

    if ($isApplying) {
        file_put_contents($file, withImport((string) $changed, 'Tests\\Architecture\\Engine\\ArchitectureTester', 'ScanCache'));
    }
}

$classes = array_values(array_unique([...array_keys($registered), ...registeredValidators("{$root}/tests/Architecture/Engine/ArchitectureTester.php")]));
sort($classes);
echo "{$rewritten} calls, ".count($classes).' validators to register'.PHP_EOL;

if ($isApplying) {
    writeValidators("{$root}/tests/Architecture/Engine/ArchitectureTester.php", $classes);
}

/**
 * Every class in the folder that extends ArchitectureValidator, by its short name.
 *
 * @return array<string, string>
 */
function validatorClassesIn(string $folder): array
{
    $classes = [];

    foreach (glob("{$folder}/*.php") ?: [] as $file) {
        $code = (string) file_get_contents($file);
        $isValidator = preg_match('/^(?:final |abstract |readonly )*class (\w+) extends ArchitectureValidator\b/m', $code, $match) === 1;
        $needsArguments = preg_match('/function __construct\(\s*(?:[^)]*?\$\w+(?!\s*=)[,\s)])/s', $code) === 1;

        if ($isValidator && ! $needsArguments) {
            $classes[$match[1]] = 'Tests\\Architecture\\Support\\'.$match[1];
        }
    }

    return $classes;
}

/**
 * The code with the import added, and the other import dropped when nothing names it any more.
 */
function withImport(string $code, string $class, string $unusedName): string
{
    $import = "use {$class};";

    if (! str_contains($code, $import)) {
        preg_match_all('/^use [^;]+;$/m', $code, $imports);
        $lines = [...$imports[0], $import];
        sort($lines);
        $first = $imports[0][0];
        $last = end($imports[0]);
        $start = (int) strpos($code, $first);
        $end = (int) strpos($code, $last) + strlen($last);
        $code = substr($code, 0, $start).implode("\n", $lines).substr($code, $end);
    }

    $withoutUnused = (string) preg_replace('/^use [^;]*\\\\'.$unusedName.";\n/m", '', $code);
    $isStillNamed = preg_match('/\b'.$unusedName.'::/', $withoutUnused) === 1;

    return $isStillNamed ? $code : $withoutUnused;
}

/**
 * Writes the tester's FACT_SCANS list: every scan a named test reads, by its class constant.
 *
 * @param  list<string>  $classes
 */
function writeValidators(string $file, array $classes): void
{
    $code = (string) file_get_contents($file);
    $entries = array_map(fn (string $class) => '        \\'.$class.'::class,', $classes);
    $list = "private const array FACT_SCANS = [\n".implode("\n", $entries)."\n    ];";
    $code = (string) preg_replace('/private const array FACT_SCANS = \[[^\]]*\];/s', $list, $code, 1);
    file_put_contents($file, $code);
}

/**
 * The fact scans the tester registers already.
 *
 * @return list<string>
 */
function registeredValidators(string $file): array
{
    $code = (string) file_get_contents($file);
    preg_match('/private const array FACT_SCANS = \[([^\]]*)\];/s', $code, $list);
    preg_match_all('/^\s+\\\\?([\w\\\\]+)::class,$/m', $list[1] ?? '', $matches);
    preg_match_all('/^use ([\w\\\\]+\\\\(\w+));$/m', $code, $imports);
    $imported = array_combine($imports[2], $imports[1]);

    return array_map(fn (string $class) => $imported[$class] ?? ltrim($class, '\\'), $matches[1]);
}
