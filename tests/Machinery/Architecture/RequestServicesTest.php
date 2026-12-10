<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RequestServiceScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A request reads its input and nothing more: a method that takes a service or a repository to look something up
 * moves that lookup into a resolver.
 */
final class RequestServicesTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_request_method_takes_a_service(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders), 'Look it up in a resolver: ');
    }

    public function test_a_request_method_taking_a_repository_is_listed(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/RequestServices')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame(['tests/Fixtures/RequestServices/Http/Requests/NoteRequest.php:12'], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(RequestServiceScan::class, $folders) as $path => $results) {
            $file = str_replace(base_path().'/', '', $path);

            foreach ($results as $result) {
                $faults[] = "{$file}:{$result['line']}\t{$result['method']}({$result['service']})";
            }
        }

        sort($faults);

        return $faults;
    }
}
