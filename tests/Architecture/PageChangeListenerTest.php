<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\WordLineScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Pages refresh only on the events of exactly what changed: a frontend file that listens for page.changed itself, or a
 * page listener that ends a fact in one broad page change, would read every open page again, so the scan names its
 * file and line. One scoped fact that refreshes several fields passes.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every line of the frontend and of the page listeners.')]
final class PageChangeListenerTest extends TestCase
{
    private const string HOW_TO_FIX
        = 'Mark the props live on the server; Inertia\'s Echo transport listens to their events and reads them.';

    private const string HOW_TO_FIX_BROADCAST
        = 'Declare the lists the fact changes with ListSubjectFact, or its live value with LiveValueChanged.';

    /**
     * A listen call on page.changed, with or without the leading dot, on a channel or on the user's channel.
     */
    private const string LISTENER = '/(?:listen|listenOnUserChannel)\(\s*[\'"`]\.?page\.changed[\'"`]/';

    /**
     * A page listener that yields the broad page change.
     */
    private const string BROAD_YIELD = '/yield\s+new\s+PageChanged\(/';

    private const string FIXTURE = 'tests/Fixtures/PageChangeListeners';

    private const string DELIVERY_FIXTURE = 'tests/Fixtures/NativeDelivery';

    public function test_no_frontend_file_listens_for_page_changes(): void
    {
        $folders = [resource_path('js'), ...(DomainFileReader::domainFolders('resources/js'))];

        $this->assertNoResults(WordLineScan::in(self::LISTENER, $folders), self::HOW_TO_FIX);
    }

    public function test_a_page_change_listener_is_found_by_file_and_line_with_or_without_its_dot(): void
    {
        $fixture = base_path(self::FIXTURE.'/declaredListener.ts');
        $found = WordLineScan::in(self::LISTENER, [base_path(self::FIXTURE)]);

        $this->assertSame(["{$fixture}:2", "{$fixture}:3", "{$fixture}:5"], $found);
    }

    public function test_no_page_listener_ends_a_fact_in_a_broad_page_change(): void
    {
        $folders = [app_path(), ...(DomainFileReader::domainFolders('src'))];

        $this->assertNoResults(WordLineScan::in(self::BROAD_YIELD, $folders), self::HOW_TO_FIX_BROADCAST);
    }

    public function test_a_broad_page_change_is_found_at_its_yield_and_a_scoped_fact_passes(): void
    {
        $found = WordLineScan::in(self::BROAD_YIELD, [base_path(self::DELIVERY_FIXTURE)]);

        $this->assertSame([base_path(self::DELIVERY_FIXTURE.'/BroadPage.php').':17'], $found);
    }
}
