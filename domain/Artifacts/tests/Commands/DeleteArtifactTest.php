<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Events\ArtifactDeleted;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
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

        $this->dispatch(new DeleteArtifactCommand($artifact->id));

        $this->assertDatabaseCount('artifacts', 0);
        $this->assertRaised(ArtifactDeleted::class);
    }
}
