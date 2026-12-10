<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use RuntimeException;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fills the code blocks of the guidelines that name a file with that file as it stands, without its imports. A block
 * names its file on the line above it: <!-- code: app/Path/To/Class.php -->
 */
final class GuidelineCode extends RefactorTool
{
    private const string BLOCK = '/(<!-- code: (\S+) -->\n```php\n).*?(\n```)/s';

    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->fillBlocks(...),
        ];
    }

    private function fillBlocks(CodebaseTree $tree): void
    {
        $root = base_path();

        foreach ($tree->textFilesUnder("{$root}/.ai/guidelines", ['*.md']) as $guideline) {
            $written = $guideline->committedCode();
            $filled = (string) preg_replace_callback(
                self::BLOCK,
                static fn (array $match) => $match[1].self::codeOf("{$root}/{$match[2]}").$match[3],
                $written,
            );

            $guideline->rewriteText($filled);
        }
    }

    /**
     * The file's code below its last import: its attributes, its comment and the class.
     */
    private static function codeOf(string $path): string
    {
        if (! is_file($path)) {
            throw new RuntimeException("A guideline names a file that does not exist: {$path}");
        }

        $lines = explode("\n", rtrim((string) file_get_contents($path)));
        $imports = array_keys(array_filter($lines, static fn (string $line) => preg_match('/^(use|namespace) /', $line) === 1));
        $first = $imports === [] ? 0 : max($imports) + 1;

        return trim(implode("\n", array_slice($lines, $first)));
    }
}
