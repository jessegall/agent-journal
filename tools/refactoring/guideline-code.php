<?php

declare(strict_types=1);

use Tests\Support\ScanCache\DomainFileReader;

/**
 * Fills the code blocks of the guidelines that name a file with that file as it stands, without its imports.
 *
 *   php tools/refactoring/guideline-code.php
 *       prints each guideline with a block that differs from its file, and fails when there is one.
 *   php tools/refactoring/guideline-code.php --apply
 *       writes each such block from its file.
 *
 * A block names its file on the line above the code block: <!-- code: app/Path/To/Class.php -->
 */

require __DIR__.'/../../vendor/autoload.php';

main(array_slice($argv, 1));

/**
 * @param  list<string>  $arguments
 */
function main(array $arguments): void
{
    $root = dirname(__DIR__, 2).'/';
    $isApplied = in_array('--apply', $arguments, true);
    $stale = [];

    foreach (DomainFileReader::pathsMatching($root.'.ai/guidelines/*.md') as $guideline) {
        $written = (string) file_get_contents($guideline);
        $filled = filled($written, $root);

        if ($filled === $written) {
            continue;
        }

        $stale[] = substr($guideline, strlen($root));

        if ($isApplied) {
            file_put_contents($guideline, $filled);
        }
    }

    echo implode("\n", $stale).($stale === [] ? '' : "\n");
    echo count($stale).($isApplied ? ' guidelines written' : ' guidelines to write')."\n";

    exit($isApplied || $stale === [] ? 0 : 1);
}

/**
 * The guideline with every named block holding its file's code.
 */
function filled(string $guideline, string $root): string
{
    $block = '/(<!-- code: (\S+) -->\n```php\n).*?(\n```)/s';

    return (string) preg_replace_callback($block, fn (array $match) => $match[1].codeOf($root.$match[2]).$match[3], $guideline);
}

/**
 * The file's code below its last import: its attributes, its comment and the class.
 */
function codeOf(string $path): string
{
    if (! is_file($path)) {
        fwrite(STDERR, "A guideline names a file that does not exist: {$path}\n");

        exit(1);
    }

    $lines = explode("\n", rtrim((string) file_get_contents($path)));
    $imports = array_keys(array_filter($lines, static fn (string $line) => preg_match('/^(use|namespace) /', $line) === 1));
    $first = $imports === [] ? 0 : max($imports) + 1;

    return trim(implode("\n", array_slice($lines, $first)));
}
