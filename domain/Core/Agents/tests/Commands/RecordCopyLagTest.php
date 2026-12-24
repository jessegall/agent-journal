<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Drivers\Data\CopyLagData;
use Domain\Core\Agents\Commands\RecordCopyLag\RecordCopyLagCommand;
use Domain\Core\Agents\Events\AgentCopyLagChanged;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordCopyLagCommand::class)]
final class RecordCopyLagTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_lag_is_kept_and_raised(): void
    {
        $agent = Agent::query()->forActorId($this->agentActor()->actorId())->sole();

        $this->recordEvents();
        $this->dispatch(new RecordCopyLagCommand($agent->id, new CopyLagData('main', 'b2', 2, ['lamp.php'])));

        $lag = $agent->refresh()->copy_lag->get();

        $this->assertSame(['main', 'b2', 2, ['lamp.php']], [$lag->base, $lag->commit, $lag->commits, $lag->files]);
        $this->assertRaised(
            AgentCopyLagChanged::class,
            static fn (AgentCopyLagChanged $event): bool => $event->lag->commit === 'b2',
        );
    }
}
