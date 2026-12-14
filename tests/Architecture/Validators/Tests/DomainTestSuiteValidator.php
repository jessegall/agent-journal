<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\TestSuiteConfiguration;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Tests\DomainTestSuiteWriter;

/**
 * Every domain with tests has a test suite of its own in phpunit.xml, named after it and among the default suites, so
 * its tests run when its suite is named and in a whole run. Each fault is "path<TAB>why".
 *
 * @extends CodeValidator<string>
 */
final readonly class DomainTestSuiteValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            'phpunit.xml',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('phpunit.xml'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $configuration = new TestSuiteConfiguration(dirname($file->path), $file->code);
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');

        return array_map(static fn (string $fault): string => "{$relative}\t{$fault}", $configuration->faults());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Every domain has a test suite of its own. Write them with php tools/refactor domain-test-suites --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new DomainTestSuiteWriter();
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('a domain without its suite or outside the default suites is named', [
                        'tests/Fixtures/DomainTestSuites',
                    ], [
                        'tests/Fixtures/DomainTestSuites/phpunit.xml	the Gamma suite is not one of the default suites: add it to defaultTestSuite',
                        'tests/Fixtures/DomainTestSuites/phpunit.xml	the Beta domain has no test suite of its own: add <testsuite name="Beta"> with domain/Beta/tests',
                        'tests/Fixtures/DomainTestSuites/phpunit.xml	the Beta suite is not one of the default suites: add it to defaultTestSuite',
                    ]),
                ];
            }
        };
    }
}
