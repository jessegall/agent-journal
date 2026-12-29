<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\RenameArtifact\RenameArtifactCommand;
use Domain\Artifacts\Data\RenameArtifactData;
use Domain\Artifacts\Events\ArtifactRenamed;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenameArtifactCommand::class)]
final class RenameArtifactTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_the_title_changes_and_the_event_names_the_artifact(): void
    {
        $this->actor();

        $artifact = $this->artifactOf($this->agentActor());

        $this->recordEvents();

        $this->dispatch(new RenameArtifactCommand($artifact->id, RenameArtifactData::new('Delivery screens')));

        $this->assertSame('Delivery screens', Artifact::query()->findOrFail($artifact->id)->title);
        $this->assertRaised(ArtifactRenamed::class);
    }
}
