<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\InertiaRenders;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A page action returns its page object, which names its component and renders itself: no controller renders an
 * Inertia page or returns Inertia's response.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every controller file.')]
final class PageActionsReturnPageObjectsTest extends TestCase
{
    private const string HOW_TO_FIX = 'Return the page object, which extends PageObject and names its component:';

    public function test_no_controller_renders_an_inertia_page_itself(): void
    {
        $folders = [base_path('app/Http/Controllers'), ...glob(base_path('domain/*/src/Http/Controllers'), GLOB_ONLYDIR) ?: []];
        $renders = array_filter(ScanCache::findingsInFolders(new InertiaRenders(), $folders));

        $this->assertNoResults(array_keys($renders), self::HOW_TO_FIX);
    }

    public function test_a_render_call_and_a_response_return_are_found_and_a_page_object_return_is_not(): void
    {
        $folder = base_path('tests/Fixtures/PageActions/Controllers');

        $renders = array_filter(ScanCache::findingsInFolders(new InertiaRenders(), [$folder]));

        $this->assertSame(["{$folder}/RenderingController.php" => [15, 17, 22]], $renders);
    }
}
