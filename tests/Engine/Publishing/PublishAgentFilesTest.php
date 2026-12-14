<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Jobs\InstallAgentPublication;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Bus;

#[EngineTest(PublishAgentFilesCommand::class)]
final class PublishAgentFilesTest extends EngineTestCase
{
    public function test_each_agent_gets_the_next_delivery_and_one_that_never_started_gets_its_publication(): void
    {
        Bus::fake([InstallAgentPublication::class]);

        $started = $this->actor()->getKey();
        $neverStarted = $this->newActor()->getKey();
        $data = CreatePublicationVersionData::from(['files' => []]);

        $this->dispatch(new CreatePublicationVersionCommand($started, 0, $data));

        $this->dispatch(new PublishAgentFilesCommand([$started, $neverStarted]));

        $this->assertDatabaseHas('agent_publications', ['actor_id' => $started, 'requested_number' => 1]);
        $this->assertDatabaseHas('agent_publications', ['actor_id' => $neverStarted, 'requested_number' => 1]);
        Bus::assertDispatched(InstallAgentPublication::class, static fn (InstallAgentPublication $job): bool => $job->actorId === $started && $job->requestNumber === 1);
        Bus::assertDispatchedTimes(InstallAgentPublication::class, 2);
    }
}
