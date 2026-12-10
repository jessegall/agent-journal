<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\LiveValueScan;

/**
 * A live field reads a real domain value: one made from a clock or a hash of what it shows is found, and a deferred
 * script read passes.
 */
final class LiveValueTokensTest extends TestCase
{
    public function test_a_live_field_made_from_a_clock_or_a_hash_is_found_and_a_deferred_script_passes(): void
    {
        $folder = base_path('tests/Deprecated/Fixtures/NativeDelivery');
        $clock = "{$folder}/ClockPage.php";
        $script = "{$folder}/DeferredScript.php";

        $found = ArchitectureTester::findingsByFile(LiveValueScan::class, [$clock, $script]);

        $this->assertArrayHasKey($clock, $found);
        $this->assertSame([19, 24], array_column($found[$clock], 'line'));
        $this->assertArrayHasKey($script, $found);
        $this->assertSame([], $found[$script]);
    }
}
