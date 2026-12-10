<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A test reaches its database only through Tests\Deprecated\Support\RefreshHookDatabase, never through one of Laravel's database
 * traits directly, so every test passes the hook database guard. A file's fact is each such trait it uses; the fixtures
 * and the hook trait itself are left out when the files are judged together.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class TestDatabaseTraitValidator extends ArchitectureValidator
{
    private const array LARAVEL_DATABASE_TRAITS = [
        RefreshDatabase::class,
        DatabaseMigrations::class,
        DatabaseTruncation::class,
        DatabaseTransactions::class,
    ];

    private const string FIXTURES = 'tests/Fixtures';

    private const string HOOK_TRAIT = 'tests/Deprecated/Support/RefreshHookDatabase.php';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'test-database-traits:1';
    }

    public function paths(): array
    {
        return [base_path('tests')];
    }

    public function collect(ParsedFile $file): array
    {
        $used = [];

        foreach (NodeIndex::findInstanceOf($file->statements, TraitUse::class) as $traitUse) {
            foreach ($traitUse->traits as $trait) {
                if (in_array($trait->toString(), self::LARAVEL_DATABASE_TRAITS, true)) {
                    $used[] = $trait->toString();
                }
            }
        }

        return $used;
    }

    /**
     * The files that use a Laravel database trait, leaving out the fixtures and the hook trait.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $offenders = [];

        foreach ($facts as $path => $traits) {
            if ($traits !== [] && ! self::isSkipped($path)) {
                $offenders[] = $path;
            }
        }

        return $offenders;
    }

    public function message(): string
    {
        return 'These test files use a Laravel database trait; use Tests\Deprecated\Support\RefreshHookDatabase instead.';
    }

    private static function isSkipped(string $path): bool
    {
        $fixtures = base_path(self::FIXTURES);

        return $path === base_path(self::HOOK_TRAIT) || str_starts_with($path, $fixtures.'/');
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
                return [new FixtureCase('a test case using a laravel database trait is named', ['tests/Deprecated/Fixtures/TestDatabaseTraits', 'tests/Deprecated/Fixtures/TestDatabaseTraits/RefreshingCase.php'], [])];
            }
        };
    }
}
