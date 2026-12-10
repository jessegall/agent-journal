<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CollectionArrayScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

final class ResolvedCollectionsTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It scans PHP source for array functions that consume resolved collections.')]
    public function test_collection_operations_use_collection_methods(): void
    {
        $paths = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ArchitectureTester::findingsInFolders(CollectionArrayScan::class, $paths);

        $messages = [];

        foreach ($findings as $path => $calls) {
            foreach ($calls as $call) {
                $messages[] = "{$path}:{$call['line']} {$call['function']} uses a resolved Collection as an array. Use {$call['method']}.";
            }
        }

        $this->assertNoResults($messages);
    }

    public function test_array_functions_are_found_on_direct_and_assigned_collection_conversions(): void
    {
        $fixture = base_path('tests/Fixtures/CollectionArrays/CollectionExample.php');
        $findings = ArchitectureTester::findings(CollectionArrayScan::class, [$fixture]);

        $this->assertSame([
            ['line' => 13, 'function' => 'array_filter', 'method' => 'filter'],
            ['line' => 14, 'function' => 'array_values', 'method' => 'values'],
        ], $findings);
    }
}
