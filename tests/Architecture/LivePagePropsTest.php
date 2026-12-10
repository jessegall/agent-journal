<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\LiveValueScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A live page prop is a property typed Inertia's LiveProp whose #[DataResolver] names its events in `invalidatedBy`: no
 * page lists its live props, no extraProps() builds one by hand, no class makes a LiveProp outside the one place that
 * marks props live, no page or resolver reads a clock or hash token, and no resolver invokes a sibling prop's resolver.
 */
final class LivePagePropsTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_every_live_page_value_is_a_property_typed_live(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders), 'Type it LiveProp with #[DataResolver(..., invalidatedBy: [...])]: ');
    }

    public function test_a_list_a_hand_built_value_a_made_live_value_and_a_live_property_without_events_are_listed(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/LivePageProps')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);
        sort($locations);

        $this->assertSame([
            'tests/Fixtures/LivePageProps/HandBuiltPage.php:23',
            'tests/Fixtures/LivePageProps/ListedPage.php:21',
            'tests/Fixtures/LivePageProps/NoteWindowPage.php:14',
            'tests/Fixtures/LivePageProps/UnnamedEventsPage.php:14',
        ], $locations);
    }

    public function test_a_live_field_made_from_a_clock_or_a_hash_is_found_and_a_deferred_script_passes(): void
    {
        $folder = base_path('tests/Fixtures/NativeDelivery');
        $clock = "{$folder}/ClockPage.php";
        $script = "{$folder}/DeferredScript.php";

        $found = ArchitectureTester::findingsByFile(LiveValueScan::class, [$clock, $script]);

        $this->assertArrayHasKey($clock, $found);
        $this->assertSame([19, 24], array_column($found[$clock], 'line'));
        $this->assertArrayHasKey($script, $found);
        $this->assertSame([], $found[$script]);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(LiveValueScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
