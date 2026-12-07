<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ModelReadScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Records are read through resolvers: a model has no static method that queries, and only a model marked RootModel
 * has a resolver, because every other model is read through the root it belongs to. What breaks this today is listed
 * in a baseline that only shrinks.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class ModelReadTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ModelReads';

    private const string BASELINE = 'tests/Architecture/Support/model-read-baseline.json';

    public function test_a_static_read_and_a_child_resolver_are_found_and_a_constructor_and_a_root_are_not(): void
    {
        $expected = [
            'tests/Fixtures/ModelReads/Models/Note.php: static read Note::findNewest',
            'tests/Fixtures/ModelReads/Resolvers/NoteLineResolver.php: resolver of a child NoteLine',
        ];

        $this->assertSame($expected, array_keys(self::findingsIn([base_path(self::FIXTURES)])));
    }

    public function test_only_the_findings_in_the_baseline_read_a_model_the_old_way(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertSame(self::baselineAt(self::BASELINE), self::findingsIn($folders));
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $message = 'A static read or a child resolver was added: read the record through the resolver of its root.';

        $this->assertBaselineOnlyShrinks(self::BASELINE, $message);
    }

    /**
     * Every finding as "path: what", counted.
     *
     * @param  list<string>  $folders
     * @return array<string, int>
     */
    public static function findingsIn(array $folders): array
    {
        $factsByFile = ScanCache::findingsInFolders(new ModelReadScan(), $folders);
        $roots = self::rootsIn($factsByFile);
        $found = [];

        foreach ($factsByFile as $path => $facts) {
            foreach ($facts as $fact) {
                [$type, $subject] = explode(':', $fact, 2);
                $finding = self::findingOf($type, $subject, $roots);

                if ($finding !== '') {
                    $found[self::relativeOf($path).': '.$finding] = 1;
                }
            }
        }

        ksort($found);

        return $found;
    }

    /**
     * @param  array<string, true>  $roots
     */
    private static function findingOf(string $type, string $subject, array $roots): string
    {
        return match (true) {
            $type === 'read' => "static read {$subject}",
            $type === 'resolver' && ! isset($roots[$subject]) => "resolver of a child {$subject}",
            default => '',
        };
    }

    /**
     * @param  array<string, list<string>>  $factsByFile
     * @return array<string, true>
     */
    private static function rootsIn(array $factsByFile): array
    {
        $roots = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
                if (str_starts_with($fact, 'root:')) {
                    $roots[substr($fact, 5)] = true;
                }
            }
        }

        return $roots;
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }
}
