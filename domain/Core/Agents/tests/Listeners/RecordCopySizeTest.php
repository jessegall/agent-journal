<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use App\Engine\Options\Some;
use Domain\Core\Agents\Listeners\RecordCopySize;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(RecordCopySize::class)]
final class RecordCopySizeTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_agent_whose_copy_was_measured_keeps_its_size(): void
    {
        $actorId = $this->agentActor()->actorId();
        $events = $this->app->make(Dispatcher::class);

        $events->dispatch(new AgentCopyMeasured($actorId, new Some(2048)));
        $events->dispatch(new AgentCopyMeasured($this->newActor()->actorId(), new Some(4096)));

        $this->assertSame(2048, Agent::query()->forActorId($actorId)->sole()->copy_bytes->get());
        $this->assertSame(1, Agent::query()->withCopy()->count());
    }
}
