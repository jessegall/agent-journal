<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Pages\LiveValueScan;

/**
 * A live field reads a real domain value: one made from a clock or a hash of what it shows is found, and a deferred
 * script read passes.
 */
final class LiveValueTokensTest extends TestCase
{
    public function test_a_resolver_that_supplies_its_own_signals_passes(): void
    {
        $page = base_path('tests/Fixtures/Packages/test-extension/src/Http/Pages/NotesIndexPage.php');

        $found = CodeValidatorRegistry::findingsByFile(LiveValueScan::class, [$page]);

        $this->assertSame([], $found[$page]);
    }

    public function test_a_live_field_made_from_a_clock_or_a_hash_is_found_and_a_deferred_script_passes(): void
    {
        $folder = base_path('tests/Fixtures/NativeDelivery');
        $clock = "{$folder}/ClockPage.php";
        $script = "{$folder}/DeferredScript.php";

        $found = CodeValidatorRegistry::findingsByFile(LiveValueScan::class, [$clock, $script]);

        $this->assertArrayHasKey($clock, $found);
        $this->assertSame([19, 24], array_column($found[$clock], 'line'));
        $this->assertArrayHasKey($script, $found);
        $this->assertSame([], $found[$script]);
    }
}
