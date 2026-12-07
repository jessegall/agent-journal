<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\RelationQueryScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Only a model queries its relations: other code reads a loaded relation as a property or calls a method of the model,
 * such as one of its generated relation traits ($chat->getMessage($id)). What breaks this today is listed in a
 * baseline that only shrinks.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class RelationQueryTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/RelationQueries';

    private const string BASELINE = 'tests/Architecture/Support/relation-query-baseline.json';

    public function test_a_query_on_a_relation_outside_its_model_is_found_and_the_query_inside_the_model_is_not(): void
    {
        $expected = ['tests/Fixtures/RelationQueries/Readers/NoteReader.php: queries the relation lines'];

        $this->assertSame($expected, array_keys(self::findingsIn([base_path(self::FIXTURES)])));
    }

    public function test_only_the_findings_in_the_baseline_query_a_relation_outside_its_model(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertSame(self::baselineAt(self::BASELINE), self::findingsIn($folders));
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $message = 'A relation was queried outside its model: call a method of the model, such as getMessage($id).';

        $this->assertBaselineOnlyShrinks(self::BASELINE, $message);
    }

    /**
     * Every finding as "path: queries the relation name".
     *
     * @param  list<string>  $folders
     * @return array<string, int>
     */
    public static function findingsIn(array $folders): array
    {
        $factsByFile = ScanCache::findingsInFolders(new RelationQueryScan(), $folders);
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
