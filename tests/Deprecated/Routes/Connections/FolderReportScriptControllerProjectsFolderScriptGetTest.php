<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A folder script is served only under the one-time code of a live request, with that code inside it, and reports
 * to this journal's folder address; any other code is not found.
 */
#[TestsRoute('GET', 'connections.projects.folder-script')]
final class FolderReportScriptControllerProjectsFolderScriptGetTest extends RouteEntryTestCase
{
    private const string CODE = 'Kx3mQ9vT2pL7wR4nY8bF1cH6jD0sA5gE2uZ9qW3tV7k';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $this->issueRequestFor(self::CODE);

        return RouteCall::as(Caller::Public)->parameters(['code' => self::CODE]);
    }

    public function test_the_script_of_a_live_request_carries_its_code_and_reports_to_the_journal(): void
    {
        $this->issueRequestFor(self::CODE);

        $script = (string) $this->get(route('connections.projects.folder-script', ['code' => self::CODE]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(self::CODE, $script);
        $this->assertStringContainsString(route('connections.projects.folder-reports'), $script);
        $this->assertStringContainsString(route('connections.projects.folder-report-status'), $script);
    }

    public function test_a_code_no_live_request_waits_on_is_not_found(): void
    {
        $this->get(route('connections.projects.folder-script', ['code' => self::CODE]))->assertNotFound();
    }

    private function issueRequestFor(string $code): void
    {
        $digest = $this->app->make(OneTimeCode::class)->digestOf($code);
        $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand($digest));
    }
}
