<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A unit test class that uses a database trait, which a unit test may not: it runs without the database, so it stays
 * fast.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class UnitTestDatabaseTraitValidator extends ArchitectureValidator
{
    private const array TRAITS = [RefreshHookDatabase::class, CommitsHookRecords::class];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'unit-test-database-trait:1';
    }

    public function paths(): array
    {
        return [base_path('tests/Unit'), ...ParsedFile::filesMatching(base_path('domain/*/tests/Unit'))];
    }

    public function collect(ParsedFile $file): array
    {
        $location = substr($file->path, strlen(base_path()) + 1);
        $found = [];

        foreach ($file->reflectors() as $class) {
            if (! $class->isClass()) {
                continue;
            }

            $used = array_map(fn (Reflector $trait) => $trait->name(), $class->allTraits());

            foreach (array_intersect(self::TRAITS, $used) as $trait) {
                $name = ParsedFile::reflectionOf($trait)->shortName();
                $found[] = "{$location} uses {$name}: ".$this->message();
            }
        }

        return $found;
    }

    public function message(): string
    {
        return 'a unit test runs without the database, so move it to its entry test or to tests/Machinery.';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a unit test with a database trait is listed', ['tests/Deprecated/Fixtures/UnitTests/tests/Unit', 'tests/Deprecated/Fixtures/UnitTests/tests/Unit/DatabaseUnitTest.php'], ['tests/Deprecated/Fixtures/UnitTests/tests/Unit/DatabaseUnitTest.php uses RefreshHookDatabase: a unit test runs without the database, so move it to its entry test or to tests/Machinery.'])];
            }
        };
    }
}
