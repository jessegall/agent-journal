<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\Option;
use App\Engine\Parsing\MatchRemover;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\SectionDividerSyntax;
use Tests\Architecture\Support\SectionLayout;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Rewrites each comment that divides a class into the one form, // ----------[ Name ]----------, keeping its words
 * as the name; a divider whose words are more than two is left to be named by hand.
 */
final class SectionDividerWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->layOutDividers(...),
        ];
    }

    /**
     * Writes each divider in its one form with its blank lines, and drops the only one of a class. A file a step before
     * changed is left for the next run, as the lines of its tree no longer match its code.
     */
    private function layOutDividers(CodebaseTree $tree): void
    {
        foreach ($tree->files(['class', 'trait', 'enum', 'interface']) as $file) {
            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $rewrites = self::rewritesOf(SectionDividerSyntax::dividersIn($file->statements));
            $code = self::withLinesRewritten($file->committedCode(), $rewrites);

            $file->rewriteText(SectionLayout::of($code, $file->statements)->code());
        }
    }

    /**
     * The divider each line becomes, for the dividers not in their form whose words make a short name.
     *
     * @param  array<int, string>  $dividers
     * @return array<int, string>
     */
    private static function rewritesOf(array $dividers): array
    {
        $rewrites = [];

        foreach ($dividers as $line => $divider) {
            $name = SectionDividerSyntax::nameOf($divider);

            if (! SectionDividerSyntax::hasForm($divider) && Option::fromText($name)->isDefined() && SectionDividerSyntax::isShortName($name)) {
                $rewrites[$line] = SectionDividerSyntax::dividerOf($name);
            }
        }

        return $rewrites;
    }

    /**
     * The code with each of the lines replaced by its divider, keeping the line's indent.
     *
     * @param  string  $code
     * @param  array<int, string>  $rewrites
     * @return string
     */
    private static function withLinesRewritten(string $code, array $rewrites): string
    {
        $lines = explode("\n", $code);

        foreach ($rewrites as $number => $divider) {
            $indent = MatchRemover::remove('/\S.*$/', $lines[$number - 1]);

            $lines[$number - 1] = $indent.$divider;
        }

        return implode("\n", $lines);
    }

    // ----------[ Tests ]----------

    /**
     * Dividers of other forms take the one form, and a divider whose name reads as a sentence is left.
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
                        'Dividers of other forms take the one form; a name of many words is left.',
                        new SectionDividerWriter(),
                        [
                            'tests/Fixtures/RefactorTools/SectionDividers/Steps.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'The only divider of a class goes, and every other one gets a blank line above and below it.',
                        new SectionDividerWriter(),
                        [
                            'tests/Fixtures/RefactorTools/SectionDividers/Alone.php',
                        ],
                    ),
                ];
            }
        };
    }
}
