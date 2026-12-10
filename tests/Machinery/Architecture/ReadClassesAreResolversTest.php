<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ReadClassScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A class named for a read (a Reader, a Query, a Finder or a Repository) that reads records, by a model or a resolver,
 * is a resolver itself. It fails on every place it finds.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class ReadClassesAreResolversTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ReadClasses';

    public function test_a_read_class_that_reads_records_is_found_and_one_that_reads_none_is_not(): void
    {
        $found = self::readClassesIn([base_path(self::FIXTURES)]);

        $this->assertSame([
            'Tests\\Fixtures\\ReadClasses\\NoteReader',
            'Tests\\Fixtures\\ReadClasses\\NoteRepository',
            'Tests\\Fixtures\\ReadClasses\\NoteTitleQuery',
        ], $found);
    }

    public function test_every_read_class_is_a_resolver(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::readClassesIn($folders));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function readClassesIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(ReadClassScan::class, $folders) as $findings) {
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
}
