<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpToken;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Splits a plain string literal that makes its line wider than 120 characters into concatenated parts at spaces, each
 * continuation on its own line one indent deeper, so every line fits. Strings with interpolation are left for a user.
 */
final class LongStringSplitter extends RefactorTool
{
    /**
     * The limit.
     */
    private const int LIMIT = 120;

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->splitStrings(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    #[AllowsEveryFile('it lays out every PHP file')]
    private function splitStrings(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            $this->splitIn($file);
        }
    }

    /**
     * @param  TreeFile  $file
     * @return void
     */
    private function splitIn(TreeFile $file): void
    {
        $source = $file->committedCode();
        $lines = explode("\n", $source);
        $rewrittenPieces = [];
        $column = 0;
        $isInsideDoubleQuotes = false;

        foreach (PhpToken::tokenize($source) as $token) {
            $text = $token->text;
            $line = $lines[$token->line - 1];

            if ($token->id === ord('"')) {
                $isInsideDoubleQuotes = ! $isInsideDoubleQuotes;
            }

            $isLong = strlen($line) > self::LIMIT && ! str_contains($text, "\n") && $column + strlen($text) + 3 > self::LIMIT;

            if ($isLong && $isInsideDoubleQuotes && $token->id === T_ENCAPSED_AND_WHITESPACE) {
                $text = self::splitInterpolated($text, $line, $column);
            }

            if ($isLong && $token->id === T_CONSTANT_ENCAPSED_STRING && strlen($text) > 40) {
                $indent = substr($line, 0, strspn($line, " \t\n\v\f\r"));

                $text = self::splitLiteral($text, $column, $indent.'    ');
            }

            $rewrittenPieces[] = $text;

            $lastNewline = strrpos($text, "\n");
            $column = $lastNewline === false ? $column + strlen($text) : strlen($text) - $lastNewline - 1;
        }

        $rewritten = implode($rewrittenPieces);

        $file->rewriteText($rewritten);
    }

    /**
     * The text of a double-quoted string part cut at its last space that fits, the rest on a continuation line.
     */
    private static function splitInterpolated(string $text, string $line, int $column): string
    {
        $indent = substr($line, 0, strspn($line, " \t\n\v\f\r"));
        $cut = strrpos(substr($text, 0, max(1, self::LIMIT - $column - 3)), ' ');

        if ($cut === false || $cut === 0 || str_ends_with(substr($text, 0, $cut + 1), '\\')) {
            return $text;
        }

        return substr($text, 0, $cut + 1).'"'."\n".$indent.'    ."'.substr($text, $cut + 1);
    }

    /**
     * The literal split into quoted parts joined by a dot, each continuation on a new line at the given indent, so
     * that no part starts past the first part's column and every line stays within the limit.
     */
    private static function splitLiteral(string $literal, int $firstColumn, string $indent): string
    {
        $quote = $literal[0];
        $body = substr($literal, 1, -1);
        $pieces = [];
        $capacity = self::LIMIT - $firstColumn - 3;

        while (strlen($body) > $capacity) {
            $cut = strrpos(substr($body, 0, $capacity), ' ');

            if ($cut === false || $cut === 0) {
                break;
            }

            $piece = substr($body, 0, $cut + 1);

            if (str_ends_with($piece, '\\')) {
                break;
            }

            $pieces[] = $quote.$piece.$quote;

            $body = substr($body, $cut + 1);
            $capacity = self::LIMIT - strlen($indent) - 5;
        }

        $pieces[] = $quote.$body.$quote;

        return implode("\n".$indent.'.', $pieces);
    }

    // ----------[ Tests ]----------

    /**
     * A literal that makes its line too wide is cut at a space into two lines; a short line stays as it is.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A literal past the limit is split at a space, a short line stays.',
                        new LongStringSplitter(),
                        [
                            'tests/Fixtures/RefactorTools/SplitLongStrings/Banner.php',
                        ],
                    ),
                ];
            }
        };
    }
}
