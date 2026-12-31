<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\ReportBrokenScreens\ReportBrokenScreensCommand;
use Domain\Artifacts\Data\BrokenScreensData;
use Domain\Artifacts\Events\ArtifactLeftBroken;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportBrokenScreensCommand::class)]
final class ReportBrokenScreensTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_the_event_names_the_artifact_the_agent_and_the_screens(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $artifact = $this->artifactOf($agent);

        $this->recordEvents();
        $this->dispatch(new ReportBrokenScreensCommand($artifact->id, new BrokenScreensData($agent->actorId(), ['loop'])));

        $this->assertRaised(
            ArtifactLeftBroken::class,
            static fn (ArtifactLeftBroken $event): bool => $event->artifactId === $artifact->id
                && $event->agentActorId === $agent->actorId()
                && $event->screens === ['loop'],
        );
    }
}
