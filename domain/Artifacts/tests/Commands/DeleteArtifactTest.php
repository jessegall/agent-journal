<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Events\ArtifactDeleted;
use Domain\Artifacts\Jobs\RemoveKeptArtifactFiles;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteArtifactCommand::class)]
final class DeleteArtifactTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_the_artifact_goes_and_the_event_names_it(): void
    {
        $this->actor();

        $artifact = $this->artifactOf($this->agentActor());

        $this->recordEvents();
        Queue::fake([RemoveKeptArtifactFiles::class]);

        $this->dispatch(new DeleteArtifactCommand($artifact->id));

        Queue::assertPushed(
            static fn (RemoveKeptArtifactFiles $job): bool => $job->artifactId === $artifact->id,
        );

        $this->assertDatabaseCount('artifacts', 0);
        $this->assertRaised(ArtifactDeleted::class);
    }

    #[WritesRecords('a review of a version, without publishing one')]
    public function test_deleting_it_during_a_review_takes_the_copy_and_has_its_folder_removed(): void
    {
        $this->actor();

        $artifact = $this->artifactOf($this->agentActor());
        $releaseId = (string) Str::ulid();

        DB::table('artifact_versions')->insert([
            'id' => (string) Str::ulid(),
            'artifact_id' => $artifact->id,
            'number' => 1,
            'actor_id' => 'agent',
            'change' => 'Made it.',
        ]);
        DB::table('artifact_releases')->insert([
            'id' => $releaseId,
            'artifact_id' => $artifact->id,
            'version' => 1,
            'reviewer_actor_id' => 'person',
            'origin' => 'https://journal.example',
            'door' => 'direct',
            'title' => 'Screens',
            'type' => 'design',
            'writer_rules' => 'rules',
            'state' => 'preparing',
            'review_deadline' => now()->addMinutes(30),
        ]);

        Queue::fake();

        $this->dispatch(new DeleteArtifactCommand($artifact->id));

        $this->assertDatabaseCount('artifact_releases', 0);

        Queue::assertPushed(RemoveReleaseFolder::class, static fn (RemoveReleaseFolder $job): bool => $job->releaseId === $releaseId);
    }
}
