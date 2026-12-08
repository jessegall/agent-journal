<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ModelReadScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Records are read through resolvers: a model has no static method that queries, and only a model marked RootModel has
 * a resolver, exactly one, because every other model is read through the root it belongs to. No resolver builds itself
 * from a selection. It fails on every place it finds.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class ModelReadTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ModelReads';

    public function test_static_reads_child_second_and_selection_resolvers_are_found_and_a_constructor_and_a_root_are_not(): void
    {
        $expected = [
            'tests/Fixtures/ModelReads/Models/Note.php: static read Note::findNewest',
            'tests/Fixtures/ModelReads/Resolvers/ArchivedNoteResolver.php: second resolver ArchivedNoteResolver of Note',
            'tests/Fixtures/ModelReads/Resolvers/KeyedNoteResolver.php: selection resolver KeyedNoteResolver',
            'tests/Fixtures/ModelReads/Resolvers/NoteLineResolver.php: resolver of a child NoteLine',
        ];

        $this->assertSame($expected, array_keys(self::findingsIn([base_path(self::FIXTURES)])));
    }

    public function test_no_class_reads_a_model_the_old_way(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::findingsIn($folders));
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
        $firstResolvers = self::firstResolversIn($factsByFile);
        $found = [];

        foreach ($factsByFile as $path => $facts) {
            foreach ($facts as $fact) {
                [$type, $subject] = explode(':', $fact, 2);
                $finding = self::findingOf($type, $subject, $roots, $firstResolvers);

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
     * @param  array<string, string>  $firstResolvers  the first resolver of each model, by the model's name
     */
    private static function findingOf(string $type, string $subject, array $roots, array $firstResolvers): string
    {
        return match ($type) {
            'read' => "static read {$subject}",
            'resolver' => self::resolverFinding($subject, $roots, $firstResolvers),
            'selection' => "selection resolver {$subject}",
            default => '',
        };
    }

    /**
     * @param  array<string, true>  $roots
     * @param  array<string, string>  $firstResolvers
     */
    private static function resolverFinding(string $subject, array $roots, array $firstResolvers): string
    {
        [$model, $resolver] = explode(':', $subject, 2);

        return match (true) {
            ! isset($roots[$model]) => "resolver of a child {$model}",
            $firstResolvers[$model] !== $resolver => "second resolver {$resolver} of {$model}",
            default => '',
        };
    }

    /**
     * The resolver each model keeps: the one named after it, else the first by name; every other one is a second.
     *
     * @param  array<string, list<string>>  $factsByFile
     * @return array<string, string>
     */
    private static function firstResolversIn(array $factsByFile): array
    {
        $resolvers = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
                if (str_starts_with($fact, 'resolver:')) {
                    [, $model, $resolver] = explode(':', $fact, 3);
                    $resolvers[$model][] = $resolver;
                }
            }
        }

        $first = [];

        foreach ($resolvers as $model => $named) {
            sort($named);
            $namedResolver = "{$model}Resolver";
            $first[$model] = in_array($namedResolver, $named, true) ? $namedResolver : $named[0];
        }

        return $first;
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
