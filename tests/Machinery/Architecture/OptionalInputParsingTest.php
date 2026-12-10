<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\OptionalInputReadScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A request reads an optional field through ParsesOptionalInput, never with its own filled() guard or empty-string check
 * that gives null.
 */
final class OptionalInputParsingTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_request_reads_an_optional_field_by_hand(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders), 'Read each through ParsesOptionalInput: ');
    }

    public function test_a_presence_guard_and_an_empty_input_validation_are_listed_and_a_default_and_a_plain_value_are_not(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/OptionalInputReads')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);
        sort($locations);

        $this->assertSame([
            'tests/Fixtures/OptionalInputReads/Http/Requests/NoteRequest.php:20',
            'tests/Fixtures/OptionalInputReads/Http/Requests/NoteRequest.php:9',
        ], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(OptionalInputReadScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
