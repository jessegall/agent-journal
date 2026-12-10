<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RelationQueryScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Only a model queries its relations: other code reads a loaded relation as a property or calls a method of the model,
 * such as one of its generated relation traits ($chat->getMessage($id)). It fails on every place it finds.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class RelationQueryTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/RelationQueries';

    public function test_a_query_on_a_relation_outside_its_model_is_found_and_the_query_inside_the_model_is_not(): void
    {
        $expected = ['tests/Fixtures/RelationQueries/Readers/NoteReader.php: queries the relation lines'];

        $this->assertSame($expected, array_keys(self::findingsIn([base_path(self::FIXTURES)])));
    }

    public function test_no_class_queries_a_relation_outside_its_model(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::findingsIn($folders));
    }

    /**
     * Every finding as "path: queries the relation name".
     *
     * @param  list<string>  $folders
     * @return array<string, int>
     */
    public static function findingsIn(array $folders): array
    {
        $factsByFile = ArchitectureTester::findingsInFolders(RelationQueryScan::class, $folders);
        $relations = self::relationsIn($factsByFile);
        $found = [];

        foreach ($factsByFile as $path => $facts) {
            foreach ($facts as $fact) {
                [$type, $name] = explode(':', $fact, 2);

                if ($type === 'query' && isset($relations[$name])) {
                    $found[self::relativeOf($path).": queries the relation {$name}"] = 1;
                }
            }
        }

        ksort($found);

        return $found;
    }

    /**
     * @param  array<string, list<string>>  $factsByFile
     * @return array<string, true>
     */
    private static function relationsIn(array $factsByFile): array
    {
        $relations = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
                if (str_starts_with($fact, 'relation:')) {
                    $relations[substr($fact, strlen('relation:'))] = true;
                }
            }
        }

        return $relations;
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }
}
