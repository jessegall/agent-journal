<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\Process\Process;
use Tests\Architecture\Support\ModelQueryBaseline;
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A model query starts only in a resolver: a static query(), locked(), find... or a builder call forwarded through the
 * model, and a static find or lock method declared on a model, are refused anywhere else. The queries not yet moved
 * are listed in a baseline that only shrinks.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app, the domains and the tests.')]
final class ModelQueryOwnershipTest extends TestCase
{
    private const array STARTERS = ['query', 'locked', 'newQuery', 'newModelQuery', 'all', 'with', 'on'];

    private const array BASE_FILES = [JournalBuilder::class, BuildsJournalQueries::class];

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

    public function test_only_the_queries_in_the_baseline_start_outside_a_resolver(): void
    {
        $this->assertSame(ModelQueryBaseline::remaining(), self::projectFindings());
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $committed = new Process(['git', 'show', 'HEAD:tests/Architecture/Support/model-query-baseline.json'], base_path());
        $committed->run();

        if (! $committed->isSuccessful()) {
            $this->markTestSkipped('The baseline has no committed version yet.');
        }

        $before = ModelQueryBaseline::decoded($committed->getOutput());
        $grown = [];

        foreach (ModelQueryBaseline::remaining() as $path => $signatures) {
            foreach ($signatures as $signature => $count) {
                $limit = $before[$path][$signature] ?? 0;

                if ($count > $limit) {
                    $grown[] = "{$path}: {$signature} ({$count}, was {$limit})";
                }
            }
        }

        $this->assertNoResults($grown, 'A query started outside a resolver was added to the baseline: move it into a resolver.');
    }

    /**
     * @return array<string, array<string, int>>
     */
    private static function projectFindings(): array
    {
        $folders = [app_path(), base_path('tests'), database_path('seeders'), ...DomainFileReader::domainCode()];

        return self::findingsIn($folders);
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, array<string, int>>
     */
    private static function findingsIn(array $folders): array
    {
        $grouped = [];

        foreach (ScanCache::findingsInFolders(new ModelQueryOwnershipScan(), $folders) as $path => $findings) {
            $relative = ltrim(str_replace(base_path(), '', $path), '/');

            if (self::isOutsideTheRule($relative, $folders)) {
                continue;
            }

            foreach ($findings as $finding) {
                $signature = self::signatureOf($finding);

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

    /**
     * @param  array{kind: string, line: int, receiver: string, operation: string, location: string}  $finding
     */
    private static function signatureOf(array $finding): string|null
    {
        if (! Reflector::extendsType($finding['receiver'], Model::class)) {
            return null;
        }

        $short = Reflector::of($finding['receiver'])->shortName();

        if ($finding['kind'] === 'declares') {
            return "declares {$finding['location']}";
        }

        if (! self::startsAQuery($finding['receiver'], $finding['operation']) || self::isAdmitted($finding['location'])) {
            return null;
        }

        return "{$finding['location']} starts {$short}::{$finding['operation']}";
    }

    /**
     * @param  class-string<Model>  $model
     */
    private static function startsAQuery(string $model, string $operation): bool
    {
        if (in_array($operation, self::STARTERS, true) || str_starts_with($operation, 'find')) {
            return true;
        }

        $declared = Reflector::of($model);

        return ! $declared->hasMethod($operation) || ! $declared->method($operation)->isStatic();
    }

    /**
     * A resolver may start a query, and so may its generated makers, the builder and the trait that make every model's
     * query.
     */
    private static function isAdmitted(string $location): bool
    {
        $class = explode('::', $location)[0];

        return in_array($class, self::BASE_FILES, true)
            || Reflector::extendsType($class, Resolver::class)
            || self::isResolverMakers($class);
    }

    /**
     * Whether the class is a trait only a subject resolver may use.
     */
    private static function isResolverMakers(string $class): bool
    {
        if (! Reflector::exists($class) || ! Reflector::of($class)->isTrait()) {
            return false;
        }

        $comment = Reflector::of($class)->documentationComment()->getOrElse('');

        return str_contains($comment, '@phpstan-require-implements SubjectResolver');
    }
}
