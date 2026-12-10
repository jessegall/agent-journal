<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\SourceShapedValueScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

final class SourceShapedValuesTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It scans PHP source for callers that reshape method results.')]
    public function test_method_results_are_shaped_where_they_are_returned(): void
    {
        $findings = ArchitectureTester::findingsInFolders(SourceShapedValueScan::class, [app_path(), ...DomainFileReader::domainCode()]);
        $locations = [];

        foreach ($findings as $path => $lines) {
            foreach ($lines as $line) {
                $locations[] = "{$path}:{$line}";
            }
        }

        $this->assertNoResults($locations, 'Return the required shape from the source method.');
    }

    public function test_ternary_match_shorthand_and_coalesce_report_a_method_result(): void
    {
        $path = base_path('tests/Fixtures/SourceShapedValues/ReadCursor.php');

        $this->assertSame([12, 13, 17, 18], ArchitectureTester::findings(SourceShapedValueScan::class, [$path]));
    }
}
