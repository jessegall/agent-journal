<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Support\TestSectionWriterTestCase;
use Tools\Refactoring\PHP\Support\TestHome;

/**
 * Lays out the fixtures and tests sections of every architecture rule, and moves each old rule test in.
 */
final class RuleTestSectionWriter extends TestSectionWriter
{

    // ----------[ Steps ]----------

    #[Override]
    protected function home(): TestHome
    {
        return TestHome::rules();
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
                return new RuleTestSectionWriter();
            }

            #[Override]
            protected function fixtureRoot(): string
            {
                return 'tests/Fixtures/RefactorTools/RuleTestSections/project';
            }

            #[Override]
            protected function classFolder(): string
            {
                return 'tests/Architecture/Validators/';
            }

            #[Override]
            protected function classNoun(): string
            {
                return 'Rule';
            }

            #[Override]
            protected function expectedImports(): string
            {
                return "use Tests\\Architecture\\Engine\\CodeValidator;\n"
                    ."use Tests\\Architecture\\Engine\\CodeValidatorTestCase;\n";
            }

            #[Override]
            protected function expectedOpening(): string
            {
                return "{\n    // ----------[ Rule ]----------\n\n    public function key(): string";
            }

            #[Override]
            protected function bodyDivider(): string
            {
                return '[ Rule ]';
            }

            #[Override]
            protected function emptyTests(): string
            {
                return "    // ----------[ Tests ]----------\n\n"
                    ."    /**\n"
                    ."     * Its own tests, for what its fixtures cannot say: none written yet.\n"
                    ."     */\n"
                    ."    public function tests(): CodeValidatorTestCase\n"
                    ."    {\n"
                    ."        return new class(\$this) extends CodeValidatorTestCase {};\n"
                    ."    }\n"
                    ."}\n";
            }
        };
    }
}
