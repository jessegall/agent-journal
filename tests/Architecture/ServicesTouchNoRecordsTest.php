<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\ModelResolver;
use Tests\Architecture\Support\ModelChangeCallerCheck;
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Architecture\Support\NamedTypeScan;
use Tests\Architecture\Support\QueryStartCheck;
use Tests\Fixtures\ServicesTouchNoRecords\NoteResolver;
use Tests\Fixtures\ServicesTouchNoRecords\NoteService;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A class named Service only talks to something outside the journal: it names no resolver, starts no model query and
 * calls no model change. A read goes to its caller, a change is the command that makes it. It fails on every place
 * it finds.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains, and reads their call graph.')]
final class ServicesTouchNoRecordsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ServicesTouchNoRecords';

    public function test_a_service_that_reads_a_resolver_is_found_and_one_that_runs_a_program_is_not(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);

        $this->assertSame([self::resolverFindingOf(NoteService::class, NoteResolver::class)], $found);
    }

    public function test_no_service_touches_records(): void
    {
        $this->assertNoResults(self::findingsIn([app_path(), ...DomainFileReader::domainCode()]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $findings = [...self::resolverUses($folders), ...self::queryStarts($folders), ...self::modelChanges($folders)];
        $unique = array_values(array_unique($findings));
        sort($unique);

        return $unique;
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function resolverUses(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new NamedTypeScan(), $folders) as $uses) {
            foreach ($uses as $use) {
                if (self::isInService($use['class']) && Reflector::extendsType($use['type'], ModelResolver::class)) {
                    $found[] = self::resolverFindingOf($use['class'], $use['type']);
                }
            }
        }

        return $found;
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function queryStarts(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new ModelQueryOwnershipScan(), $folders) as $starts) {
            foreach ($starts as $start) {
                $signature = QueryStartCheck::signatureOf($start);

                if ($signature !== null && self::isInService($start['location'])) {
                    $found[] = $signature;
                }
            }
        }

        return $found;
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function modelChanges(array $folders): array
    {
        $changes = new ModelChangeCallerCheck($folders)->findings();

        return array_values(array_filter($changes, self::isInService(...)));
    }

    /**
     * Whether the method or finding is in a class named Service.
     */
    private static function isInService(string $location): bool
    {
        $class = explode('::', $location)[0];

        return str_ends_with($class, 'Service');
    }

    private static function resolverFindingOf(string $service, string $resolver): string
    {
        $short = class_basename($resolver);

        return "{$service} reads through {$short}";
    }
}
