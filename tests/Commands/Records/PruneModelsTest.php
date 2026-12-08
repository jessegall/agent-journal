<?php

declare(strict_types=1);

namespace Tests\Commands\Records;

use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Projects\Models\ProjectExportAttempt;
use App\Records\Commands\PruneModels\PruneModelsCommand;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Every pruned model loses the records its prunable() query names: an expired request to add a folder goes, its digest
 * with it, and a live one stays.
 */
#[TestsCommand(PruneModelsCommand::class)]
final class PruneModelsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_expired_record_goes_and_a_live_one_stays(): void
    {
        $owner = $this->journal->owner();
        $expiredId = $owner->asOwner(new IssueProjectExportAttemptCommand('digest-1', null))->get()->id;
        $this->travel(ProjectExportAttempt::MINUTE_LIMIT + 1)->minutes();
        $liveId = $owner->asOwner(new IssueProjectExportAttemptCommand('digest-2', null))->get()->id;

        $this->journal->asSystem(new PruneModelsCommand());

        $this->assertSame([$liveId], ProjectExportAttempt::query()->acrossActors()->pluck('id')->all());
        $this->assertNotSame($expiredId, $liveId);
    }

    public function test_pruning_with_nothing_due_keeps_every_record(): void
    {
        $owner = $this->journal->owner();
        $liveId = $owner->asOwner(new IssueProjectExportAttemptCommand('digest-1', null))->get()->id;

        $this->journal->asSystem(new PruneModelsCommand());

        $this->assertSame([$liveId], ProjectExportAttempt::query()->acrossActors()->pluck('id')->all());
    }
}
