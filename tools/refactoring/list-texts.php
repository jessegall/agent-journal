<?php

declare(strict_types=1);

/**
 * Lists every text a user reads on screen as "file:line<TAB>text" for review: a .vue template's text and label-like
 * attributes, label-like keys in .vue and .ts scripts, and what a PHP method named for a screen text returns.
 *
 *   php tools/refactoring/list-texts.php resources/js app
 *       prints every text.
 *   php tools/refactoring/list-texts.php --check tools/refactoring/naming/reviewed-texts.txt resources/js app
 *       prints the texts not on the reviewed list and fails while there is one.
 *   php tools/refactoring/list-texts.php --accept tools/refactoring/naming/reviewed-texts.txt resources/js app
 *       writes every current text to the reviewed list, after they were read and the odd ones rewritten.
 */

use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Architecture\Support\FrontendTextScan;
use Tests\Architecture\Support\ScreenText;

require dirname(__DIR__, 2).'/vendor/autoload.php';
require_once __DIR__.'/php-parse.php';

/**
 * PHP methods whose returned strings a user reads.
 */
const TEXT_METHODS = [
    'label',
    'labels',
    'description',
    'title',
    'heading',
    'summary',
    'placeholder',
    'hint',
    'messages',
];

$arguments = array_slice($argv, 1);
$mode = in_array($arguments[0] ?? null, ['--check', '--accept'], true) ? array_shift($arguments) : '--list';
$reviewedFile = $mode === '--list' ? '' : (string) array_shift($arguments);
$texts = screenTexts($arguments);
$current = array_values(array_unique(array_map(static fn (ScreenText $text) => $text->reviewLine(), $texts)));
sort($current);

if ($mode === '--list') {
    foreach ($texts as $text) {
        echo "{$text->file}:{$text->line}\t{$text->text}\n";
    }

    exit(0);
}

if ($mode === '--accept') {
    file_put_contents($reviewedFile, implode("\n", $current)."\n");
    echo count($current)." texts recorded as reviewed in {$reviewedFile}\n";

    exit(0);
}

$reviewed = is_file($reviewedFile) ? file($reviewedFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
$unreviewed = array_values(array_diff($current, $reviewed ?: []));

if ($unreviewed === []) {
    echo 'All '.count($current)." screen texts were reviewed.\n";

    exit(0);
}

echo count($unreviewed).' screen texts were not reviewed yet; read each aloud, rewrite what a user would not say '
    ."(a label is the short word a dashboard shows, an explanation a plain sentence), then record them with --accept:\n";

foreach ($texts as $text) {
    if (in_array($text->reviewLine(), $unreviewed, true)) {
        echo "  {$text->text} ({$text->file}:{$text->line})\n";
        $unreviewed = array_values(array_diff($unreviewed, [$text->reviewLine()]));
    }
}

exit(1);

/**
 * @param  list<string>  $folders  folders or single files
 * @return list<ScreenText>
 */
function screenTexts(array $folders): array
{
    $texts = [];

    foreach ($folders as $folder) {
        $files = is_file($folder)
            ? [new SplFileInfo($folder)]
            : new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = $file->getPathname();

            if (str_contains($path, '/generated/') || str_contains($path, '.test.') || str_contains($path, '/node_modules/')) {
                continue;
            }

            $found = match ($file->getExtension()) {
                'vue' => [
                    ...FrontendTextScan::inTemplate($path),
                    ...FrontendTextScan::inScript($path),
                ],
                'ts' => FrontendTextScan::inScript($path),
                'php' => phpTexts($path),
                default => [],
            };
            array_push($texts, ...$found);
        }
    }

    usort($texts, static fn (ScreenText $a, ScreenText $b) => [
        $a->file,
        $a->line,
    ] <=> [
        $b->file,
        $b->line,
    ]);

    return $texts;
}

/**
 * The strings a PHP method named for a screen text holds.
 *
 * @return list<ScreenText>
 */
function phpTexts(string $path): array
{
    $statements = parsedOnce($path, (string) file_get_contents($path));
    $finder = new NodeFinder();
    $texts = [];

    foreach ($finder->findInstanceOf($statements, ClassMethod::class) as $method) {
        if (! in_array($method->name->toLowerString(), TEXT_METHODS, true)) {
            continue;
        }

        foreach ($finder->findInstanceOf($method->stmts ?? [], String_::class) as $string) {
            $texts[] = FrontendTextScan::isReadable($string->value)
                ? new ScreenText(FrontendTextScan::oneLine($string->value), $path, $string->getStartLine())
                : null;
        }
    }

    return array_values(array_filter($texts));
}
