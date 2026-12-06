<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use Illuminate\Database\Eloquent\Model;
use JsonException;
use Symfony\Component\Process\Process;
use Tests\Architecture\Support\ReadClassScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A class named for a read (a Reader, a Query or a Finder) that reads records, by a model or a resolver, is a resolver
 * itself. The read classes not yet turned into resolvers are listed in a baseline that only shrinks.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class ReadClassesAreResolversTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ReadClasses';

    private const string BASELINE = 'tests/Architecture/Support/read-class-baseline.json';

    public function test_a_read_class_that_reads_records_is_found_and_one_that_reads_none_is_not(): void
    {
        $found = self::readClassesIn([base_path(self::FIXTURES)]);

        $this->assertSame([
            'Tests\\Fixtures\\ReadClasses\\NoteReader',
            'Tests\\Fixtures\\ReadClasses\\NoteTitleQuery',
        ], $found);
    }

    public function test_only_the_read_classes_in_the_baseline_are_no_resolvers(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertSame(self::baseline(), self::readClassesIn($folders));
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $committed = new Process(['git', 'show', 'HEAD:'.self::BASELINE], base_path());
        $committed->run();

        if (! $committed->isSuccessful()) {
            $this->markTestSkipped('The baseline has no committed version yet.');
        }

        $before = self::decoded($committed->getOutput());
        $added = array_values(array_diff(self::baseline(), $before));

        $this->assertNoResults($added, 'A read class was added to the baseline: make it a resolver.');
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function readClassesIn(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new ReadClassScan(), $folders) as $findings) {
            foreach ($findings as $finding) {
                if (self::isReadOutsideAResolver($finding['class'], $finding['reaches'])) {
                    $found[] = $finding['class'];
                }
            }
        }

        sort($found);

        return $found;
    }

    /**
     * @param  list<string>  $reaches
     */
    private static function isReadOutsideAResolver(string $class, array $reaches): bool
    {
        if (Reflector::extendsType($class, Resolver::class)) {
            return false;
        }

        return array_any($reaches, self::readsRecords(...));
    }

    private static function readsRecords(string $class): bool
    {
        return Reflector::extendsType($class, Model::class) || Reflector::extendsType($class, Resolver::class);
    }

    /**
     * @return list<string>
     *
     * @throws JsonException
     */
    private static function baseline(): array
    {
        return self::decoded((string) file_get_contents(base_path(self::BASELINE)));
    }

    /**
     * @return list<string>
     *
     * @throws JsonException
     */
    private static function decoded(string $json): array
    {
        /** @var list<string> $classes */
        $classes = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return $classes;
    }
}
