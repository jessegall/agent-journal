<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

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
 * Breaks a PHP line wider than 120 characters before each of its outermost logical or ternary operators, each
 * continuation one indent deeper with the operator first; a line with none breaks its method chain one call per line.
 */
final class LongConditionBreaker extends RefactorTool
{
    /**
     * The limit.
     */
    private const int LIMIT = 120;

    /**
     * The operators a long line breaks before, besides a ternary's question mark.
     */
    private const array BREAK_BEFORE = [
        T_BOOLEAN_AND,
        T_BOOLEAN_OR,
        T_LOGICAL_AND,
        T_LOGICAL_OR,
        T_COALESCE,
    ];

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
        $tokens = array_values(PhpToken::tokenize($source));
        $byLine = [];

        foreach ($tokens as $index => $token) {
            $byLine[$token->line][] = $index;
        }

        $breaks = [];

        foreach ($lines as $number => $line) {
            $breaks += self::breaksOfLine($tokens, $byLine[$number + 1] ?? [], $line);
        }

        if ($breaks === []) {
            return;
        }

        $pieces = [];

        foreach ($tokens as $index => $token) {
            if (isset($breaks[$index])) {
                $written = implode($pieces);

                $pieces = [
                    rtrim($written, ' '),
                    "\n",
                    $breaks[$index],
                ];
            }

            $pieces[] = $token->text;
        }

        $rewritten = implode($pieces);

        $file->rewriteText($rewritten);
    }

    /**
     * The indent each token of a long line gets a break before, by the token's index.
     *
     * @param  list<PhpToken>  $tokens
     * @param  list<int>  $indexes  the tokens of the line
     * @param  string  $line
     * @return array<int, string>
     */
    private static function breaksOfLine(array $tokens, array $indexes, string $line): array
    {
        $trimmed = ltrim($line);

        if (strlen($line) <= self::LIMIT || Option::fromValue($trimmed)->isEmpty() || $trimmed[0] === '*' || str_starts_with($trimmed, '//')) {
            return [];
        }

        $candidates = self::operatorsOf($tokens, $indexes);

        if ($candidates === []) {
            $candidates = self::chainSteps($tokens, $indexes);
        }

        if ($candidates === []) {
            return [];
        }

        $outermost = min(array_column($candidates, 1));

        $indent = substr($line, 0, strspn($line, " \t\n\v\f\r"));
        $breaks = [];

        foreach ($candidates as [$index, $candidateDepth]) {
            if ($candidateDepth === $outermost) {
                $breaks[$index] = $indent.'    ';
            }
        }

        return $breaks;
    }

    /**
     * Each operator of the line a break may come before, with its bracket depth.
     *
     * @param  list<PhpToken>  $tokens
     * @param  list<int>  $indexes
     * @return list<array{int, int}>
     */
    private static function operatorsOf(array $tokens, array $indexes): array
    {
        $depth = 0;
        $candidates = [];
        $openTernaries = [];

        foreach ($indexes as $index) {
            $token = $tokens[$index];

            if (in_array($token->text, ['(', '[', '{'], true) && $token->id < 256) {
                $depth++;
            }

            if (in_array($token->text, [')', ']', '}'], true) && $token->id < 256) {
                $depth--;
            }

            if (self::breaksBefore($token)) {
                $candidates[] = [
                    $index,
                    $depth,
                ];

                if ($token->text === '?') {
                    $openTernaries[$depth] = ($openTernaries[$depth] ?? 0) + 1;
                }
            }

            if ($token->text === ':' && $token->id < 256 && ($openTernaries[$depth] ?? 0) > 0) {
                $openTernaries[$depth]--;

                $candidates[] = [
                    $index,
                    $depth,
                ];
            }
        }

        return $candidates;
    }

    /**
     * Whether the token is an operator a long line breaks before: a logical one, a null coalescing one, or a
     * ternary's question mark.
     */
    private static function breaksBefore(PhpToken $token): bool
    {
        return in_array($token->id, self::BREAK_BEFORE, true) || $token->text === '?';
    }

    /**
     * The arrows of a method chain on the line at its outermost depth, after the first call: a line with no operator
     * to break at breaks its chain one call per line instead, keeping the first call on the receiver's line.
     *
     * @param  list<PhpToken>  $tokens
     * @param  list<int>  $indexes
     * @return list<array{int, int}>
     */
    private static function chainSteps(array $tokens, array $indexes): array
    {
        $depth = 0;
        $arrows = [];

        foreach ($indexes as $index) {
            $token = $tokens[$index];

            if (in_array($token->text, ['(', '[', '{'], true) && $token->id < 256) {
                $depth++;
            }

            if (in_array($token->text, [')', ']', '}'], true) && $token->id < 256) {
                $depth--;
            }

            if ($token->id === T_OBJECT_OPERATOR || $token->id === T_NULLSAFE_OBJECT_OPERATOR) {
                $arrows[] = [
                    $index,
                    $depth,
                ];
            }
        }

        if ($arrows === []) {
            return [];
        }

        $outermost = min(array_column($arrows, 1));
        $atOutermost = array_values(array_filter($arrows, static fn (array $arrow) => $arrow[1] === $outermost));

        if (count($atOutermost) > 2) {
            return array_slice($atOutermost, 1);
        }

        return [];
    }

    // ----------[ Tests ]----------

    /**
     * A long condition breaks before each outermost && with the operator first, a long call chain breaks one call per
     * line after the first, and a long comment stays; nothing is written.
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
                        'a long condition breaks before each outer operator, a long chain breaks per call and a long comment stays',
                        new LongConditionBreaker(),
                        [
                            'tests/Fixtures/RefactorTools/BreakLongConditions/Conditions.php',
                        ],
                    ),
                ];
            }
        };
    }
}
