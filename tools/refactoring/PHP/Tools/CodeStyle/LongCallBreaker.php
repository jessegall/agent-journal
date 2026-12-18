<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;
use PhpToken;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Breaks each PHP line wider than 120 characters, a chain of method calls one call to a line and any other at its
 * widest call or signature. A call with named arguments gets each on a line of its own when such a line opens it, or
 * when an argument stands behind the end of an array over several lines. Lines that are conditions, strings or comments are left for a user.
 */
final class LongCallBreaker extends RefactorTool
{
    /**
     * The limit.
     */
    private const int LIMIT = 120;

    /**
     * A line that ends an array and goes on with a named argument.
     */
    private const string ARGUMENT_BEHIND_ARRAY = '/^\s*\], \w+: /';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->breakLines(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    #[AllowsEveryFile('it lays out every PHP file')]
    private function breakLines(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            $this->breakIn($file);
        }
    }

    /**
     * @param  TreeFile  $file
     * @return void
     */
    private function breakIn(TreeFile $file): void
    {
        $source = $file->committedCode();
        $lines = explode("\n", $source);
        $long = [];

        foreach ($lines as $number => $line) {
            $isLong = strlen($line) > self::LIMIT && ! self::isLeftForAUser($line);

            if ($isLong || preg_match(self::ARGUMENT_BEHIND_ARRAY, $line) === 1) {
                $long[] = $number + 1;
            }
        }

        if ($long === []) {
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

            $open = self::namedCallOpening($tokens, $lineNumber) ?? self::widestGroupOpening($tokens, $lineNumber);

            if ($open !== null) {
                $breaks[$open] = true;
            }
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
     * @param  int  $lineNumber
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
     * @param  array<int, Option<string>>  $chainBreaks  the index of each chain arrow, with the indentation of its line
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

        $pieces = [];
        $isAfterBreak = false;
        $shiftedUntil = 0;

        foreach ($tokens as $index => $token) {
            if (isset($breaks[$index])) {
                $shiftedUntil = max($shiftedUntil, self::closingOf($tokens, $index));
            }

            if ($isAfterBreak && $token->id === T_WHITESPACE) {
                $isAfterBreak = false;

                continue;
            }

            $isAfterBreak = false;

            if (isset($trailing[$index])) {
                $pieces[] = ',';
            }

            if (isset($closings[$index])) {
                $pieces[] = "\n";

                $pieces = [
                    ...$pieces,
                    ...$closings[$index],
                ];
            }

            if (isset($chainBreaks[$index])) {
                $written = implode($pieces);

                $pieces = [
                    rtrim($written, ' '),
                    "\n",
                    ...$chainBreaks[$index],
                    '    ',
                ];
            }

            $pieces[] = $token->text;

            if ($index < $shiftedUntil && $token->id === T_WHITESPACE && str_contains($token->text, "\n")) {
                $pieces[] = '    ';
            }

            $argumentIndent = $indents[$index] ?? $commas[$index] ?? null;

            if ($argumentIndent !== null) {
                $pieces = [
                    ...$pieces,
                    "\n",
                    ...$argumentIndent,
                    '    ',
                ];

                $isAfterBreak = true;
            }
        }

        return implode($pieces);
    }

    /**
     * The indentation of the line the token stands on, or of the line its text starts on when it stands behind a text
     * over several lines; none for a line that starts at the left edge.
     *
     * @param  list<PhpToken>  $tokens
     * @param  int  $index
     * @return Option<string>
     */
    private static function indentOf(array $tokens, int $index): Option
    {
        $line = $tokens[$index]->line;
        $first = $index;

        while ($first > 0 && $tokens[$first - 1]->line === $line) {
            $first--;
        }

        $previous = $tokens[$first - 1] ?? null;

        if ($previous === null) {
            return new None();
        }

        $before = $previous->text;
        $lastBreak = strrpos($before, "\n");

        if ($lastBreak === false) {
            return new None();
        }

        $indent = substr($before, $lastBreak + 1);

        if (Option::fromValue(trim($indent))->isDefined()) {
            return self::indentOf($tokens, $first - 1);
        }

        return Option::fromValue($indent);
    }

    /**
     * The tokens of the source with the line each starts on.
     *
     * @param  string  $source
     * @return list<PhpToken>
     */
    private static function tokensOf(string $source): array
    {
        return array_values(PhpToken::tokenize($source));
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
     * The index of the opening bracket of the innermost call over several lines that names its first argument and stands
     * open on the line, or null.
     *
     * @param  list<PhpToken>  $tokens
     * @param  int  $lineNumber
     * @return int|null
     */
    private static function namedCallOpening(array $tokens, int $lineNumber): int|null
    {
        $opening = null;

        foreach ($tokens as $index => $token) {
            if ($token->line > $lineNumber) {
                break;
            }

            if (! self::isCharacter($token, '(')) {
                continue;
            }

            $isNamed = ($tokens[$index + 1]->id ?? null) === T_STRING && ($tokens[$index + 2]->text ?? null) === ':';

            $closingLine = $tokens[self::closingOf($tokens, $index)]->line;

            if ($isNamed && $closingLine >= $lineNumber && $closingLine > $token->line) {
                $opening = $index;
            }
        }

        return $opening;
    }

    /**
     * The index of the opening bracket on the line whose group is widest and closes on the same line, or null.
     *
     * @param  list<PhpToken>  $tokens
     * @param  int  $lineNumber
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
     * @param  int  $open
     * @return bool
     */
    private static function opensAList(array $tokens, int $open): bool
    {
        $before = null;

        for ($index = $open - 1; $index >= 0; $index--) {
            if (Option::fromValue(trim($tokens[$index]->text))->isDefined()) {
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
     * @param  int  $open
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
     * @param  int  $open
     * @param  int  $close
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
     * @param  int  $close
     * @return bool
     */
    private static function isTrailingComma(array $tokens, int $close): bool
    {
        for ($index = $close - 1; $index >= 0; $index--) {
            if (Option::fromValue(trim($tokens[$index]->text))->isDefined()) {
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
                        'a call wider than the limit gets each argument on a line of its own',
                        new LongCallBreaker(),
                        [
                            'tests/Fixtures/RefactorTools/BreakLongCalls/Report.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a long chain of method calls gets one call to a line',
                        new LongCallBreaker(),
                        [
                            'tests/Fixtures/RefactorTools/BreakLongCalls/Chain.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a call behind a text over several lines is indented from where the text starts',
                        new LongCallBreaker(),
                        [
                            'tests/Fixtures/RefactorTools/BreakLongCalls/Notice.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a long call with named arguments and an array over several lines gets each argument on a line of its own',
                        new LongCallBreaker(),
                        [
                            'tests/Fixtures/RefactorTools/BreakLongCalls/NamedCall.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a long condition is left for a user',
                        new LongCallBreaker(),
                        [
                            'tests/Fixtures/RefactorTools/BreakLongCalls/Condition.php',
                        ],
                    ),
                ];
            }
        };
    }
}
