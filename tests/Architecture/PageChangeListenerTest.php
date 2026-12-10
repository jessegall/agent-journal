<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\PageChangeListenerValidator;
use Tests\Architecture\Validators\WordLineValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Only Inertia's live transport receives page changes: a frontend file that listens for page.changed itself would read
 * the page a second way beside the live props, so the scan names its file and line.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every line of the frontend.')]
final class PageChangeListenerTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/PageChangeListeners';

    public function test_no_frontend_file_listens_for_page_changes(): void
    {
        $this->assertNoResults(
            ArchitectureTester::findingsOf(PageChangeListenerValidator::class),
            ArchitectureTester::messageOf(PageChangeListenerValidator::class),
        );
    }

    public function test_a_page_change_listener_is_found_by_file_and_line_with_or_without_its_dot(): void
    {
        $fixture = base_path(self::FIXTURE.'/declaredListener.ts');
        $findings = ArchitectureTester::findingsByFile(PageChangeListenerValidator::class, [base_path(self::FIXTURE)]);

        $this->assertSame(["{$fixture}:2", "{$fixture}:3"], WordLineValidator::locationsOf($findings));
    }
}
