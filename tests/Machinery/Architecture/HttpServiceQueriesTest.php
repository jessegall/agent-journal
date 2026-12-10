<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HttpServiceQueryScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * An HTTP class other than a resolver never asks a service for a value with something it read from the request: that
 * lookup is a resolver.
 */
final class HttpServiceQueriesTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_http_class_but_a_resolver_queries_a_service_with_a_request_value(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders), 'Move the lookup into a resolver: ');
    }

    public function test_a_used_query_is_listed_and_a_job_a_command_and_a_resolver_are_not(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/HttpServiceQueries')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame([
            'tests/Fixtures/HttpServiceQueries/Http/Controllers/NoteController.php:27',
            'tests/Fixtures/HttpServiceQueries/Http/Controllers/NoteController.php:32',
        ], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(HttpServiceQueryScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
