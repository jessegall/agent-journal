<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use ReflectionClassConstant;
use ReflectionMethod;
use RuntimeException;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fills the code blocks of the guidelines that name a file with that file as it stands, without its imports. A block
 * names its file on the line above it: <!-- code: app/Path/To/Class.php -->
 */
final class GuidelineCode extends RefactorTool
{
    /**
     * The block.
     */
    private const string BLOCK = '/(<!-- code: (\S+) -->\n```php\n).*?(\n```)/s';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->fillBlocks(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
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

    // ----------[ Tests ]----------

    /**
     * The code a block shows is the file below its last import, and a block names its file on the line above it.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            public function test_the_code_starts_below_the_last_import(): void
            {
                $path = base_path('tests/Fixtures/RefactorTools/GuidelineCode/Sample.php');
                $codeOf = new ReflectionMethod(GuidelineCode::class, 'codeOf');

                $this->assertSame(implode("\n", [
                    '/**',
                    ' * A counter a guideline shows.',
                    ' */',
                    'final class Sample implements Countable',
                    '{',
                    '    public function count(): int',
                    '    {',
                    '        return 3;',
                    '    }',
                    '}',
                ]), $codeOf->invoke(null, $path));
            }

            public function test_a_file_that_does_not_exist_is_refused(): void
            {
                $codeOf = new ReflectionMethod(GuidelineCode::class, 'codeOf');
                $refusal = null;

                try {
                    $codeOf->invoke(null, base_path('tests/Fixtures/RefactorTools/GuidelineCode/NoSuchFile.php'));
                } catch (RuntimeException $caught) {
                    $refusal = $caught;
                }

                $this->assertInstanceOf(RuntimeException::class, $refusal);
            }

            public function test_a_block_names_its_file_on_the_line_above(): void
            {
                $block = new ReflectionClassConstant(GuidelineCode::class, 'BLOCK');
                $text = "Intro\n<!-- code: app/Path/Thing.php -->\n```php\nold code\n```\nOutro";

                $matched = preg_match((string) $block->getValue(), $text, $match);

                $this->assertSame(1, $matched);
                $this->assertSame('app/Path/Thing.php', $match[2]);
                $this->assertSame("\n```", $match[3]);
            }

            public function test_a_php_block_without_a_name_is_not_matched(): void
            {
                $block = new ReflectionClassConstant(GuidelineCode::class, 'BLOCK');

                $matched = preg_match((string) $block->getValue(), "```php\nold code\n```");

                $this->assertSame(0, $matched);
            }
        };
    }
}
