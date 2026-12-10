<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Deprecated\Projects\Enums\ProjectExportAttemptStatus;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Resolvers\Projects\ProjectExportAttemptResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner asks for a command to add a folder: a request waits under the code's digest with the chosen folder's
 * name, and a new request ends the owner's earlier open one.
 */
#[TestsCommand(IssueProjectExportAttemptCommand::class)]
final class IssueProjectExportAttemptTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_request_waits_under_its_digest_with_the_folder_name(): void
    {
        $attemptId = $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand('digest-1', 'shop'))->get()->id;

        $attempt = ProjectExportAttempt::query()->acrossActors()->findOrFail($attemptId);
        $this->assertSame(
            [ProjectExportAttemptStatus::Waiting, 'digest-1', 'shop'],
            [$attempt->status, $attempt->code_digest, $attempt->folder_name],
        );
    }

    public function test_a_new_request_ends_the_open_one(): void
    {
        $firstAttempt = $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand('digest-1'))->get()->id;

        $this->journal->asOwner(new IssueProjectExportAttemptCommand('digest-2'));

        $ended = ProjectExportAttemptResolver::one($firstAttempt)->resolve();
        $this->assertSame([ProjectExportAttemptStatus::Cancelled, null], [$ended->status, $ended->code_digest]);
    }
}
