<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Architecture\Support\QueryStartValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A model query starts only in a resolver or a model: a static query(), locked(), find... or a builder call forwarded
 * through the model, and a static find or lock method declared on a model, are refused anywhere else in app, the
 * domains and the seeders; code under tests may query. It fails on every place it finds.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app, the domains and the tests.')]
final class ModelQueryOwnershipTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ModelQueryOwnership';

    public function test_a_query_outside_a_resolver_is_found_and_a_resolver_starts_one(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);

        $this->assertSame([
            self::FIXTURES.'/Http/NoteController.php' => ['Tests\\Fixtures\\ModelQueryOwnership\\Http\\NoteController::show starts Note::query' => 1],
            self::FIXTURES.'/Http/NoteListController.php' => ['Tests\\Fixtures\\ModelQueryOwnership\\Http\\NoteListController::index starts Note::where' => 2],
            self::FIXTURES.'/Note.php' => ['declares Tests\\Fixtures\\ModelQueryOwnership\\Note::findByTitle' => 1],
            self::FIXTURES.'/Resolvers/NoteCountController.php' => ['Tests\\Fixtures\\ModelQueryOwnership\\Resolvers\\NoteCountController::count starts Note::query' => 1],
        ], $found);
    }

    public function test_no_query_starts_outside_a_resolver(): void
    {
        $this->assertNoResults(self::projectFindings());
    }

    /**
     * @return array<string, array<string, int>>
     */
    private static function projectFindings(): array
    {
        $folders = [app_path(), database_path('seeders'), ...DomainFileReader::domainCode()];

        return self::findingsIn($folders);
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, array<string, int>>
     */
    private static function findingsIn(array $folders): array
    {
        $grouped = [];

        foreach (ArchitectureTester::findingsInFolders(ModelQueryOwnershipScan::class, $folders) as $path => $findings) {
            $relative = substr($path, strlen(base_path()) + 1);

            if (self::isOutsideTheRule($relative, $folders)) {
                continue;
            }

            foreach ($findings as $finding) {
                $signature = QueryStartValidator::signatureOf($finding);

                if ($signature !== null) {
                    $grouped[$relative][$signature] = ($grouped[$relative][$signature] ?? 0) + 1;
                }
            }
        }

        foreach ($grouped as &$signatures) {
            ksort($signatures);
        }

        ksort($grouped);

        return $grouped;
    }

    /**
     * Fixtures are judged only by their own test, so the project's list never holds them.
     *
     * @param  list<string>  $folders
     */
    private static function isOutsideTheRule(string $relative, array $folders): bool
    {
        $scansFixtures = in_array(base_path(self::FIXTURES), $folders, true);

        return ! $scansFixtures && str_starts_with($relative, 'tests/Fixtures/');
    }
}
