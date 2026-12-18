<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use App\Engine\Options\Option;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\TestSuiteConfiguration;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Gives every domain with tests a test suite of its own in phpunit.xml, named after the domain and added to the default
 * suites: the fix of DomainTestSuiteValidator.
 */
final class DomainTestSuiteWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * @param  string  $root  the folder of the phpunit.xml, the project's when none is given
     */
    public function __construct(private readonly string $root = '') {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeSuites(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function writeSuites(CodebaseTree $tree): void
    {
        $root = Option::fromText($this->root)->isEmpty() ? dirname(__DIR__, 5) : $this->root;
        $file = $tree->textFile("{$root}/phpunit.xml");
        $configuration = new TestSuiteConfiguration($root, $file->committedCode());
        $written = $configuration->withEverySuite();

        if ($written !== $file->committedCode()) {
            $file->rewriteText($written);
        }
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                $root = base_path('tests/Fixtures/RefactorTools/DomainTestSuites');

                return [
                    new ToolFixtureCase('a domain without its suite gets one, named in the default suites', new DomainTestSuiteWriter($root), [
                        'tests/Fixtures/RefactorTools/DomainTestSuites/phpunit.xml',
                    ]),
                ];
            }
        };
    }
}
