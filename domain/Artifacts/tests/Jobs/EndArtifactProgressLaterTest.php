<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use Carbon\CarbonImmutable;
use Domain\Artifacts\Jobs\EndArtifactProgressLater;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\MarksScreens;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndArtifactProgressLater::class)]
final class EndArtifactProgressLaterTest extends EngineTestCase
{
    use MarksScreens;

    public function test_a_marked_publish_plans_the_end_of_the_mark_an_hour_later(): void
    {
        $this->freezeTime();

        Queue::fake([EndArtifactProgressLater::class]);

        [, $id] = $this->markedArtifact();

        Queue::assertPushed(EndArtifactProgressLater::class, static fn (EndArtifactProgressLater $job): bool => $job
            ->artifactId === $id && $job->delay->equalTo(CarbonImmutable::now()->addHour()));
    }

    public function test_it_ends_the_mark_and_an_hour_old_mark_no_longer_counts_without_it(): void
    {
        Queue::fake([EndArtifactProgressLater::class]);

        [, $id] = $this->markedArtifact();

        $this->app->call([new EndArtifactProgressLater($id, 1, CarbonImmutable::now()->addMinute()), 'handle']);

        $this->assertTrue($this->isWorkedOn($id), 'Not due yet.');

        $this->travel(61)->minutes();

        $this->assertFalse($this->isWorkedOn($id));

        $this->app->call([new EndArtifactProgressLater($id, 1, CarbonImmutable::now()), 'handle']);

        $this->assertTrue($this->artifactIn($id)->in_progress_actor_id->isEmpty());
    }

    private function artifactIn(string $id): Artifact
    {
        return Artifact::query()->findOrFail($id);
    }
}
