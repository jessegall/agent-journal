<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\WordLineScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Only Inertia's live transport receives page changes: a frontend file that listens for page.changed itself would read
 * the page a second way beside the live props, so the scan names its file and line.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every line of the frontend.')]
final class PageChangeListenerTest extends TestCase
{
    private const string HOW_TO_FIX
        = 'Mark the props live on the server; Inertia\'s Echo transport hears their events and reads them.';

    /**
     * A listen call on page.changed, with or without the leading dot.
     */
    private const string LISTENER = '/listen\(\s*[\'"`]\.?page\.changed[\'"`]/';

    private const string FIXTURE = 'tests/Fixtures/PageChangeListeners';

    public function test_no_frontend_file_listens_for_page_changes(): void
    {
        $folders = [resource_path('js'), ...(DomainFileReader::domainFolders('resources/js'))];

        $this->assertNoResults(WordLineScan::in(self::LISTENER, $folders), self::HOW_TO_FIX);
    }

    public function test_a_page_change_listener_is_found_by_file_and_line_with_or_without_its_dot(): void
    {
        $fixture = base_path(self::FIXTURE.'/declaredListener.ts');

        $this->assertSame(["{$fixture}:2", "{$fixture}:3"], WordLineScan::in(self::LISTENER, [base_path(self::FIXTURE)]));
    }
}
