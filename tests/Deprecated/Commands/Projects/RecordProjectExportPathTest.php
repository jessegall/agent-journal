<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Deprecated\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use App\Deprecated\Projects\Enums\ProjectExportAttemptStatus;
use App\Deprecated\Projects\Exceptions\FolderReportRefused;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use Carbon\CarbonImmutable;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A folder's command reports its real path with its code: the waiting request keeps the path and its code is spent,
 * and a code that waits for nothing, spent or expired, is refused alike.
 */
#[TestsCommand(RecordProjectExportPathCommand::class)]
final class RecordProjectExportPathTest extends TestCase
{
    use RefreshHookDatabase;

    private const string PATH = '/home/lee/my shop';

    public function test_the_waiting_request_keeps_the_reported_path_and_spends_its_code(): void
    {
        $attemptId = $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand('digest-1'))->get()->id;

        $this->recordPath('digest-1');

        $attempt = ProjectExportAttempt::query()->acrossActors()->whereKey($attemptId)->sole();
        $this->assertSame(
            [ProjectExportAttemptStatus::Reported, self::PATH, null, null],
            [$attempt->status, $attempt->reported_path, $attempt->code_digest, $attempt->host_machine_name],
        );
    }

    public function test_a_folder_reported_from_another_machine_keeps_that_machines_name(): void
    {
        $attemptId = $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand('digest-1'))->get()->id;

        $this->recordPath('digest-1', 'lees-mac', 'key-digest-1');

        $attempt = ProjectExportAttempt::query()->acrossActors()->whereKey($attemptId)->sole();
        $reported = [$attempt->reported_path, $attempt->host_machine_name, $attempt->folder_key_digest];
        $this->assertSame([self::PATH, 'lees-mac', 'key-digest-1'], $reported);
    }

    public function test_a_spent_code_is_refused(): void
    {
        $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand('digest-1'));
        $this->recordPath('digest-1');

        $this->expectExceptionObject(FolderReportRefused::codeUnknown());

        $this->recordPath('digest-1');
    }

    public function test_an_expired_code_is_refused(): void
    {
        $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand('digest-1'));
        $later = CarbonImmutable::now()->addMinutes(ProjectExportAttempt::MINUTE_LIMIT + 1);
        $this->journal->travelTo($later);

        $this->expectExceptionObject(FolderReportRefused::codeUnknown());

        $this->recordPath('digest-1');
    }

    private function recordPath(
        string $digest,
        string|null $hostMachineName = null,
        string|null $keyDigest = null,
    ): void {
        $report = new RecordProjectExportPathCommand($digest, self::PATH, $hostMachineName, $keyDigest);
        $this->journal->asSystem($report, 'folder report');
    }
}
