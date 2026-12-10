<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;
use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Deprecated\Projects\Enums\ProjectExportAttemptStatus;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner gives up a request to add a folder: its code is forgotten and it ends cancelled; cancelling again changes
 * nothing.
 */
#[TestsCommand(CancelProjectExportAttemptCommand::class)]
final class CancelProjectExportAttemptTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_waiting_request_ends_cancelled_without_its_code(): void
    {
        $attemptId = $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand('digest-1'))->get()->id;

        $this->journal->asOwner(new CancelProjectExportAttemptCommand($attemptId));
        $this->journal->asOwner(new CancelProjectExportAttemptCommand($attemptId));

        $attempt = ProjectExportAttempt::query()->acrossActors()->findOrFail($attemptId);
        $this->assertSame([ProjectExportAttemptStatus::Cancelled, null], [$attempt->status, $attempt->code_digest]);
    }
}
