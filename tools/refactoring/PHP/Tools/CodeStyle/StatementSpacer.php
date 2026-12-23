<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\StatementSpacing;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Writes a blank line between two statements that do not belong together. A blank line that is there already stays. Takes no
 * arguments.
 */
final class StatementSpacer extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->addBlankLines(...)];
    }

    /**
     * Writes the missing blank lines of every file.
     */
    #[AllowsEveryFile('it lays out every PHP file')]
    private function addBlankLines(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            if ($file->hasNewCode()) {
                continue;
            }

            $missing = StatementSpacing::linesNeedingBlankAfter($file->statements);

            if ($missing !== []) {
                $file->rewriteText(self::withBlankLinesAfter($file->code, $missing));
            }
        }
    }

    /**
     * The code with a blank line after each of the line numbers.
     *
     * @param  string  $code
     * @param  list<int>  $lineNumbers
     * @return string
     */
    private static function withBlankLinesAfter(string $code, array $lineNumbers): string
    {
        $after = array_flip($lineNumbers);
        $written = [];

        foreach (explode("\n", $code) as $index => $line) {
            if (isset($after[$index + 1])) {
                $line = "{$line}\n";
            }

            $written[] = $line;
        }

        return implode("\n", $written);
    }

    // ----------[ Tests ]----------

    /**
     * The groups of every method stand apart, and what belongs together stays together.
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
                $shippedFolder = 'tests/Fixtures/RefactorTools/ShippedMigrations';

                return [
                    new ToolFixtureCase(
                        'Statements that do not belong together get a blank line between them.',
                        new StatementSpacer(),
                        ['tests/Fixtures/RefactorTools/StatementSpacing/Workshop.php'],
                    ),
                    new ToolFixtureCase(
                        'A migration that was shipped keeps its code, a new one gets its blank lines.',
                        new StatementSpacer(),
                        [
                            "{$shippedFolder}/database/migrations/2026_01_01_000000_create_shelves.php",
                            "{$shippedFolder}/database/migrations/2026_01_02_000000_create_benches.php",
                            "{$shippedFolder}/tests/Architecture/shipped-migrations.txt",
                        ],
                    ),
                ];
            }
        };
    }
}
