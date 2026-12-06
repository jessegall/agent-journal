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

    public function test_polls_and_timed_page_reads_are_found_in_core_and_domains(): void
    {
        $this->assertSame(
            [
                'domain/Notes/resources/js/Notes.vue:3',
                'domain/Notes/resources/js/Notes.vue:7',
                'resources/js/Refresh.ts:1',
                'resources/js/Refresh.ts:10',
                'resources/js/Refresh.ts:5',
            ],
            new PagePollScan(base_path('tests/Fixtures/PagePolls'))->findings(),
        );
    }
}
