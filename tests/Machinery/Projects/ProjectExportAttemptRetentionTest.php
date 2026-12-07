<?php

declare(strict_types=1);

namespace Tests\Machinery\Projects;

use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Projects\Models\ProjectExportAttempt;
use App\Projects\Support\ProjectExportAttemptRetention;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A request to add a folder is removed once its ten minutes have passed, its digest with it; a live one stays.
 */
#[TestsMachinery(ProjectExportAttemptRetention::class)]
final class ProjectExportAttemptRetentionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_expired_request_goes_and_a_live_one_stays(): void
    {
        $owner = $this->journal->owner();
        $expiredId = $owner->asOwner(new IssueProjectExportAttemptCommand('digest-1', null))->get()->id;
        $this->travel(ProjectExportAttempt::MINUTE_LIMIT + 1)->minutes();
        $liveId = $owner->asOwner(new IssueProjectExportAttemptCommand('digest-2', null))->get()->id;

        $this->app->make(ProjectExportAttemptRetention::class)->prune(CarbonImmutable::now());

        $this->assertSame([$liveId], ProjectExportAttempt::query()->acrossActors()->pluck('id')->all());
        $this->assertNotSame($expiredId, $liveId);
    }
}
