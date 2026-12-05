<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\OptionalInputReadScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A request reads an optional field through ReadsOptionalInput, never with its own filled() guard or empty-string check
 * that gives null (owner 52481, 52482).
 */
final class OptionalInputReadsTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_request_reads_an_optional_field_by_hand(): void
    {
        $folders = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];

        $this->assertNoResults($this->faultsIn($folders), 'Read each through ReadsOptionalInput: ');
    }

    public function test_a_presence_guard_and_an_empty_input_check_are_listed_and_a_default_and_a_plain_value_are_not(): void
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

        foreach (ScanCache::findingsInFolders(new OptionalInputReadScan(), $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
