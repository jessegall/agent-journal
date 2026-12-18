<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Support\TestSectionWriterTestCase;
use Tools\Refactoring\PHP\Support\TestHome;

/**
 * Lays out the fixtures and tests sections of every refactor tool, and moves each old tool test in.
 */
final class ToolTestSectionWriter extends TestSectionWriter
{

    // ----------[ Steps ]----------

    #[Override]
    protected function home(): TestHome
    {
        return TestHome::tools();
    }

    // ----------[ Tests ]----------

    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends TestSectionWriterTestCase
        {
            #[Override]
            protected function tool(): TestSectionWriter
            {
                return new ToolTestSectionWriter();
            }

            #[Override]
            protected function fixtureRoot(): string
            {
                return 'tests/Fixtures/RefactorTools/ToolTestSections/project';
            }

            #[Override]
            protected function classFolder(): string
            {
                return 'tools/refactoring/PHP/Tools/';
            }

            #[Override]
            protected function classNoun(): string
            {
                return 'Tool';
            }

            #[Override]
            protected function expectedImports(): string
            {
                return "use Tools\\Refactoring\\PHP\\Support\\RefactorTool;\n"
                    ."use Tests\\Architecture\\Engine\\RefactorToolTestCase;\n";
            }

            #[Override]
            protected function expectedOpening(): string
            {
                return "{\n    // ----------[ Steps ]----------\n\n    protected function steps(): array";
            }

            #[Override]
            protected function bodyDivider(): string
            {
                return '[ Steps ]';
            }

            #[Override]
            protected function emptyTests(): string
            {
                return "    // ----------[ Tests ]----------\n\n"
                    ."    /**\n"
                    ."     * Its own tests, for what its fixtures cannot say: none written yet.\n"
                    ."     */\n"
                    ."    public static function tests(): RefactorToolTestCase\n"
                    ."    {\n"
                    ."        return new class extends RefactorToolTestCase {};\n"
                    ."    }\n"
                    ."}\n";
            }
        };
    }
}
