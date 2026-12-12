<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use PhpToken;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\InlineArgumentScan;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Breaks each PHP line wider than 120 characters, a chain of method calls one call to a line and any other at its
 * widest call or signature, and opens each new with more than two arguments in a returned or yielded call. Lines that
 * are conditions, strings or comments are left for a user.
 */
final class LongCallBreaker extends RefactorTool
{
    private const int LIMIT = 120;

    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->breakLines(...),
        ];
    }

    private function breakLines(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            $this->breakIn($file);
        }
    }

    private function breakIn(TreeFile $file): void
    {
        $source = $file->committedCode();
        $lines = explode("\n", $source);
        $long = [];

        foreach ($lines as $number => $line) {
            if (strlen($line) > self::LIMIT && ! self::isLeftForAUser($line)) {
                $long[] = $number + 1;
            }
        }

        $newLines = self::unwrappedNewLinesOf($file);

        if ($long === [] && $newLines === []) {
            return;
        }

        $tokens = self::tokensOf($source);
        $breaks = [];
        $chainBreaks = [];

        foreach ($long as $lineNumber) {
            $arrows = self::chainArrowsOn($tokens, $lineNumber);

            if ($arrows !== []) {
                $chainBreaks += array_fill_keys($arrows, self::indentOf($tokens, $arrows[0]));

                continue;
            }

            $open = self::widestGroupOpening($tokens, $lineNumber);

            if ($open !== null) {
                $breaks[$open] = true;
            }
        }

        foreach (self::newOpeningsOn($tokens, $newLines) as $open) {
            $breaks[$open] = true;
        }

        if ($breaks === [] && $chainBreaks === []) {
            return;
        }

        $file->rewriteText(self::broken($tokens, $breaks, $chainBreaks));
    }

    /**
     * The arrow of each call after the first in a chain of two or more method calls that stands on the line outside any
     * bracket; none when the line holds no such chain.
     *
     * @param  list<PhpToken>  $tokens
     * @return list<int>
     */
    private static function chainArrowsOn(array $tokens, int $lineNumber): array
    {
        $arrows = [];
        $depth = 0;
        $previous = null;

        foreach ($tokens as $index => $token) {
            if ($token->line < $lineNumber) {
                continue;
            }

            if ($token->line > $lineNumber) {
                break;
            }

            $depth += self::isOpening($token) ? 1 : 0;
            $depth -= self::isClosing($token) ? 1 : 0;
            $isArrow = $token->id === T_OBJECT_OPERATOR || $token->id === T_NULLSAFE_OBJECT_OPERATOR;

            if ($isArrow && $depth === 0 && $previous !== null && self::isCharacter($previous, ')')) {
                $arrows[] = $index;
            }

            if ($token->id !== T_WHITESPACE) {
                $previous = $token;
            }
        }

        if (count($arrows) >= 2) {
            return $arrows;
        }

        return [];
    }

    /**
     * The code with each chosen group opened, one argument to a line, and a trailing comma added.
     *
     * @param  list<PhpToken>  $tokens
     * @param  array<int, true>  $breaks  the index of each opening bracket
     * @param  array<int, string>  $chainBreaks  the index of each chain arrow, with the indentation of its line
     * @return string
     */
    private static function broken(array $tokens, array $breaks, array $chainBreaks): string
    {
        $closings = [];
        $commas = [];
        $trailing = [];
        $indents = [];

        foreach (array_keys($breaks) as $open) {
            $close = self::closingOf($tokens, $open);
            $indent = self::indentOf($tokens, $open);
            $closings[$close] = $indent;
            $indents[$open] = $indent;

            foreach (self::topLevelCommas($tokens, $open, $close) as $comma) {
                $commas[$comma] = $indent;
            }

            if (! self::isTrailingComma($tokens, $close)) {
                $trailing[$close] = true;
            }
        }

        $rewritten = '';
        $isAfterBreak = false;

        foreach ($tokens as $index => $token) {
            if ($isAfterBreak && $token->id === T_WHITESPACE) {
                $isAfterBreak = false;

                continue;
            }

            $isAfterBreak = false;

            if (isset($trailing[$index])) {
                $rewritten .= ',';
            }

            if (isset($closings[$index])) {
                $rewritten .= "\n".$closings[$index];
            }

            if (isset($chainBreaks[$index])) {
                $rewritten = rtrim($rewritten, ' ')."\n".$chainBreaks[$index].'    ';
            }

            $rewritten .= $token->text;

            $argumentIndent = $indents[$index] ?? $commas[$index] ?? null;

            if ($argumentIndent !== null) {
                $rewritten .= "\n".$argumentIndent.'    ';
                $isAfterBreak = true;
            }
        }

        return $rewritten;
    }

    /**
     * The lines of each new with more than two arguments, passed to a returned or yielded call, whose arguments do not
     * stand one per line; none for a file an earlier tool of the run changed, whose tree lines no longer match its code.
     *
     * @return list<int>
     */
    private static function unwrappedNewLinesOf(TreeFile $file): array
    {
        if ($file->committedCode() !== $file->code) {
            return [];
        }

        $news = InlineArgumentScan::unwrappedNewsIn($file->statements);

        return array_values(array_unique(array_column($news, 'line')));
    }

    /**
     * The opening bracket of the arguments of each new with more than two arguments that starts on one of the lines.
     *
     * @param  list<PhpToken>  $tokens
     * @param  list<int>  $lines
     * @return list<int>
     */
    private static function newOpeningsOn(array $tokens, array $lines): array
    {
        $openings = [];

        foreach ($tokens as $index => $token) {
            $isNewOnLine = $token->id === T_NEW && in_array($token->line, $lines, true);
            $open = $isNewOnLine ? self::argumentsOpeningAfter($tokens, $index) : null;

            if ($open !== null && count(self::topLevelCommas($tokens, $open, self::closingOf($tokens, $open))) >= 2) {
                $openings[] = $open;
            }
        }

        return $openings;
    }

    /**
     * The opening bracket of the arguments of the new at the index: the first round bracket after its class name.
     *
     * @param  list<PhpToken>  $tokens
     * @return int|null
     */
    private static function argumentsOpeningAfter(array $tokens, int $new): int|null
    {
        foreach (array_slice($tokens, $new + 1, null, true) as $index => $token) {
            if (self::isCharacter($token, '(')) {
                return $index;
            }

            $isName = in_array($token->id, [T_WHITESPACE, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true);

            if (! $isName) {
                return null;
            }
        }

        return null;
    }

    /**
     * The indentation of the line the token stands on.
     *
     * @param  list<PhpToken>  $tokens
     */
    private static function indentOf(array $tokens, int $index): string
    {
        $line = $tokens[$index]->line;
        $first = $index;

        while ($first > 0 && $tokens[$first - 1]->line === $line) {
            $first--;
        }

        $before = $first > 0 ? $tokens[$first - 1]->text : '';
        $lastBreak = strrpos($before, "\n");

        if ($lastBreak === false) {
            return '';
        }

        return substr($before, $lastBreak + 1);
    }

    /**
     * The tokens of the source with the line each starts on.
     *
     * @return list<PhpToken>
     */
    private static function tokensOf(string $source): array
    {
        return PhpToken::tokenize($source);
    }

    /**
     * Whether the token is this one character of code, never text inside a string.
     */
    private static function isCharacter(PhpToken $token, string $character): bool
    {
        return $token->id === ord($character);
    }

    /**
     * Whether the line is one the script leaves alone: a comment, or a line that continues a condition.
     */
    private static function isLeftForAUser(string $line): bool
    {
        $trimmed = ltrim($line);

        return preg_match('/^(\*|\/\/|\/\*|&&|\|\||\?|:)/', $trimmed) === 1;
    }

    /**
     * The index of the opening bracket on the line whose group is widest and closes on the same line, or null.
     *
     * @param  list<PhpToken>  $tokens
     * @return int|null
     */
    private static function widestGroupOpening(array $tokens, int $lineNumber): int|null
    {
        $best = null;
        $bestWidth = 0;
        $stack = [];

        foreach ($tokens as $index => $token) {
            if ($token->line > $lineNumber) {
                break;
            }

            if (self::isOpening($token)) {
                $stack[] = $index;
            }

            if (self::isClosing($token) && $stack !== []) {
                $open = array_pop($stack);

                if ($tokens[$open]->line !== $lineNumber || $token->line !== $lineNumber || $index - $open < 3) {
                    continue;
                }

                if (! self::opensAList($tokens, $open)) {
                    continue;
                }

                $width = 0;

                for ($inner = $open; $inner <= $index; $inner++) {
                    $width += strlen($tokens[$inner]->text);
                }

                if ($width > $bestWidth) {
                    $best = $open;
                    $bestWidth = $width;
                }
            }
        }

        return $best;
    }

    /**
     * Whether the token is a code bracket that opens a group; a bracket inside a string arrives as string text.
     */
    private static function isOpening(PhpToken $token): bool
    {
        return self::isCharacter($token, '(') || self::isCharacter($token, '[');
    }

    /**
     * Whether the token is a code bracket that closes a group.
     */
    private static function isClosing(PhpToken $token): bool
    {
        return self::isCharacter($token, ')') || self::isCharacter($token, ']');
    }

    /**
     * Whether the bracket opens an argument, parameter or array list, where a trailing comma is allowed: a square bracket
     * that starts an array, or a round one after a name, a variable, a closing bracket or the function keywords. A round
     * bracket after an operator or a control keyword only groups an expression.
     *
     * @param  list<PhpToken>  $tokens
     * @return bool
     */
    private static function opensAList(array $tokens, int $open): bool
    {
        $before = null;

        for ($index = $open - 1; $index >= 0; $index--) {
            if (trim($tokens[$index]->text) !== '') {
                $before = $tokens[$index];

                break;
            }
        }

        if ($before === null) {
            return false;
        }

        if ($tokens[$open]->text === '[') {
            return ! in_array($before->id, [T_VARIABLE, T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)
                && ! in_array($before->text, [')', ']', '}'], true);
        }

        $keywords = [
            T_IF,
            T_ELSEIF,
            T_WHILE,
            T_FOR,
            T_FOREACH,
            T_SWITCH,
            T_MATCH,
            T_CATCH,
            T_ECHO,
            T_PRINT,
            T_RETURN,
        ];

        if (in_array($before->id, $keywords, true)) {
            return false;
        }

        return in_array($before->id, [
            T_STRING,
            T_VARIABLE,
            T_NAME_QUALIFIED,
            T_NAME_FULLY_QUALIFIED,
            T_NAME_RELATIVE,
            T_STATIC,
            T_FUNCTION,
            T_FN,
            T_ARRAY,
            T_ISSET,
            T_UNSET,
            T_LIST,
            T_NEW,
        ], true) || in_array($before->text, [')', ']'], true);
    }

    /**
     * The index of the bracket that closes the one opened at the index.
     *
     * @param  list<PhpToken>  $tokens
     * @return int
     */
    private static function closingOf(array $tokens, int $open): int
    {
        $depth = 0;

        foreach (array_slice($tokens, $open, null, true) as $index => $token) {
            if (self::isOpening($token)) {
                $depth++;
            }

            if (self::isClosing($token)) {
                $depth--;
            }

            if ($depth === 0) {
                return $index;
            }
        }

        return $open;
    }

    /**
     * The indexes of the commas directly inside the bracket group, not inside a nested one.
     *
     * @param  list<PhpToken>  $tokens
     * @return list<int>
     */
    private static function topLevelCommas(array $tokens, int $open, int $close): array
    {
        $commas = [];
        $depth = 0;

        for ($index = $open + 1; $index < $close; $index++) {
            $token = $tokens[$index];

            if (self::isOpening($token) || self::isCharacter($token, '{') || $token->id === T_CURLY_OPEN) {
                $depth++;
            }

            if (self::isClosing($token) || self::isCharacter($token, '}')) {
                $depth--;
            }

            if (self::isCharacter($token, ',') && $depth === 0) {
                $commas[] = $index;
            }
        }

        return $commas;
    }

    /**
     * Whether the last token before the closing bracket is already a comma.
     *
     * @param  list<PhpToken>  $tokens
     * @return bool
     */
    private static function isTrailingComma(array $tokens, int $close): bool
    {
        for ($index = $close - 1; $index >= 0; $index--) {
            if (trim($tokens[$index]->text) !== '') {
                return $tokens[$index]->text === ',';
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A call wider than the limit gets each argument on a line of its own with a trailing comma, a short call stays, and
     * a long condition is left for a user; nothing is written.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a call wider than the limit gets each argument on a line of its own',
                        new LongCallBreaker(),
                        ['tests/Fixtures/RefactorTools/BreakLongCalls/Report.php'],
                    ),
                    new ToolFixtureCase(
                        'a new with more than two arguments in a returned call gets each argument on a line',
                        new LongCallBreaker(),
                        ['tests/Fixtures/RefactorTools/BreakLongCalls/Reply.php'],
                    ),
                    new ToolFixtureCase(
                        'a long chain of method calls gets one call to a line',
                        new LongCallBreaker(),
                        ['tests/Fixtures/RefactorTools/BreakLongCalls/Chain.php'],
                    ),
                    new ToolFixtureCase(
                        'a long condition is left for a user',
                        new LongCallBreaker(),
                        ['tests/Fixtures/RefactorTools/BreakLongCalls/Condition.php'],
                    ),
                ];
            }
        };
    }
}
