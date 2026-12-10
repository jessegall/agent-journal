<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\PagePollScan;

final class NoPagePollsTest extends TestCase
{
    public function test_browser_pages_do_not_poll_for_server_data(): void
    {
        $this->assertNoResults(new PagePollScan(base_path())->findings());
    }

    public function test_polls_timed_page_reads_and_page_reading_listeners_are_found_in_core_and_domains(): void
    {
        $this->assertSame(
            [
                'domain/Notes/resources/js/Notes.vue:3',
                'domain/Notes/resources/js/Notes.vue:7',
                'resources/js/Listeners.ts:10',
                'resources/js/Listeners.ts:5',
                'resources/js/Listeners.ts:6',
                'resources/js/Refresh.ts:1',
                'resources/js/Refresh.ts:10',
                'resources/js/Refresh.ts:5',
            ],
            new PagePollScan(base_path('tests/Fixtures/PagePolls'))->findings(),
        );
    }

    public function test_a_local_debounce_and_a_posting_timer_or_listener_pass_as_scanned_files(): void
    {
        $scan = new PagePollScan(base_path('tests/Fixtures/PagePolls'));

        $this->assertContains('resources/js/Passing.ts', $scan->paths());
        $this->assertSame([], array_filter(
            $scan->findings(),
            fn (string $finding) => str_starts_with($finding, 'resources/js/Passing.ts:'),
        ));
    }
}
