<?php

declare(strict_types=1);

/**
 * Lists what breaks the resolver shape rules, through the scan and rules ResolverShapeTest uses.
 *
 *   php tools/refactoring/resolver-shapes.php
 *       prints the count of findings per rule.
 *   php tools/refactoring/resolver-shapes.php --list [<path text>]
 *       prints every finding, or those of the files whose path holds the text.
 *   php tools/refactoring/resolver-shapes.php --write
 *       writes the findings to the test's baseline, which only shrinks.
 *   php tools/refactoring/resolver-shapes.php --docs
 *       writes the doc type of every resolver parameter marked #[ResolvesAs] whose doc type is missing or wrong.
 */

use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Architecture\Support\ResolverShapeRule;
use Tests\Architecture\Support\ResolverShapeScan;
use Tests\Support\ScanCache\ParsedFile;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';
require_once __DIR__.'/models.php';

const BASELINE = 'tests/Architecture/Support/resolver-shape-baseline.json';

main(array_slice($argv, 1));

/**
 * @param  list<string>  $arguments
 */
function main(array $arguments): void
{
    $root = dirname(__DIR__, 2).'/';

    if (in_array('--docs', $arguments, true)) {
        echo writeDocumentedTypes($root)." doc types written\n";

        return;
    }

    $found = findings($root);

    if (in_array('--write', $arguments, true)) {
        file_put_contents($root.BASELINE, json_encode($found, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    }

    if (in_array('--list', $arguments, true)) {
        $pathText = $arguments[array_search('--list', $arguments, true) + 1] ?? '';

        foreach ($found as $finding => $count) {
            echo str_contains($finding, $pathText) ? "{$count}\t{$finding}\n" : '';
        }

        return;
    }

    foreach (countsByRule($found) as $rule => $count) {
        echo "rule {$rule}\t{$count}\n";
    }

    echo 'all'."\t".array_sum($found)."\n";
}

/**
 * Every finding of the app and the domains as "path: rule n: what", counted.
 *
 * @return array<string, int>
 */
function findings(string $root): array
{
    $scan = new ResolverShapeScan();
    $found = [];

    foreach ([...phpFiles($root.'app'), ...domainSources($root)] as $file) {
        $relative = substr($file, strlen($root));

        foreach (ResolverShapeRule::faultsOf($scan->resultsIn(ParsedFile::fromPath($file))) as $fault) {
            $key = $relative.': '.$fault;
            $found[$key] = ($found[$key] ?? 0) + 1;
        }
    }

    ksort($found);

    return $found;
}

/**
 * @return list<string>
 */
function domainSources(string $root): array
{
    $files = [];

    foreach (glob($root.'domain/*/src') ?: [] as $folder) {
        array_push($files, ...phpFiles($folder));
    }

    return $files;
}

/**
 * @param  array<string, int>  $found
 * @return array<int, int>
 */
function countsByRule(array $found): array
{
    $counts = [];

    foreach ($found as $finding => $count) {
        preg_match('/: rule (\d+):/', $finding, $match);
        $rule = (int) ($match[1] ?? 0);
        $counts[$rule] = ($counts[$rule] ?? 0) + $count;
    }

    ksort($counts);

    return $counts;
}

/**
 * Writes the doc type rule 16 asks for on every parameter that lacks it, and returns how many it wrote.
 */
function writeDocumentedTypes(string $root): int
{
    $scan = new ResolverShapeScan();
    $written = 0;

    foreach ([...phpFiles($root.'app'), ...domainSources($root)] as $file) {
        $parsed = ParsedFile::fromPath($file);
        $code = $parsed->code;

        foreach (array_reverse(new NodeFinder()->findInstanceOf($parsed->statements, ClassMethod::class)) as $method) {
            foreach (wrongDocumentedTypes($scan->resultsIn($parsed), $method) as $name => $type) {
                $code = withParameterType($code, $method, $name, $type);
                $written++;
            }
        }

        if ($code !== $parsed->code) {
            file_put_contents($file, $code);
        }
    }

    return $written;
}

/**
 * The doc type each parameter of the method should have and does not, by parameter name.
 *
 * @param  list<array<string, mixed>>  $facts
 * @return array<string, string>
 */
function wrongDocumentedTypes(array $facts, ClassMethod $method): array
{
    $wrong = [];

    foreach ($facts as $fact) {
        $isOfMethod = $fact['fact'] === 'typed' && $fact['method'] === $method->name->toString() && $fact['line'] >= $method->getStartLine() && $fact['line'] <= $method->getEndLine();

        if (! $isOfMethod) {
            continue;
        }

        foreach ($fact['types'] as $type) {
            $expected = ResolverShapeRule::documentedTypeOf($type, $fact['resolvesAs']);

            if ($expected !== '' && $fact['documentedType'] !== $expected) {
                $wrong[$fact['name']] = $expected;
            }
        }
    }

    return $wrong;
}

/**
 * The code with the method's doc comment giving the parameter this type: its line replaced, added to the comment, or
 * a comment written above a method that has none.
 */
function withParameterType(string $code, ClassMethod $method, string $name, string $type): string
{
    $line = "     * @param  {$type}  \${$name}\n";
    $comment = $method->getDocComment();

    if ($comment === null) {
        $start = (int) strrpos(substr($code, 0, $method->getStartFilePos()), "\n") + 1;

        return substr($code, 0, $start)."    /**\n{$line}     */\n".substr($code, $start);
    }

    $text = $comment->getText();
    $pattern = '/^ *\* @param\s+.+?\s+\$'.preg_quote($name, '/').'(?:[ \t][^\n]*)?\n/m';
    $replaced = preg_replace($pattern, $line, $text, 1, $count);
    $added = $count === 1 ? (string) $replaced : substr($text, 0, (int) strrpos($text, '     */')).$line.'     */';

    return substr($code, 0, $comment->getStartFilePos()).$added.substr($code, $comment->getEndFilePos() + 1);
}
