<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Bus;

#[CommandTest(PublishAgentFilesCommand::class)]
final class PublishAgentFilesTest extends EngineTestCase
{
    public function test_each_agent_gets_the_next_delivery_and_one_that_never_started_gets_its_publication(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $actorId = $this->actor()->actorId();
        $neverStarted = $this->newActor()->actorId();
        $data = CreatePublicationVersionData::new([]);

        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, $data));

        $this->dispatch(new PublishAgentFilesCommand([$actorId, $neverStarted]));

        $this->assertDatabaseHas('agent_publications', [
            'actor_id' => $actorId,
            'requested_number' => 1,
        ]);

        $this->assertDatabaseHas('agent_publications', [
            'actor_id' => $neverStarted,
            'requested_number' => 1,
        ]);

        Bus::assertDispatched(
            InstallAgentPublication::class,
            static fn (InstallAgentPublication $job): bool => $job->actorId === $actorId && $job->requestNumber === 1,
        );

        Bus::assertDispatchedTimes(InstallAgentPublication::class, 2);
    }
}
