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

    public function test_only_a_file_both_sides_did_not_change_before_counts_as_new(): void
    {
        $agent = Agent::query()->forActorId($this->agentActor()->actorId())->sole();

        $this->recordEvents();

        foreach ([['a1', 1, []], ['b2', 2, ['lamp.php']], ['c3', 3, ['lamp.php']]] as [$commit, $commits, $files]) {
            $this->dispatch(new RecordCopyLagCommand($agent->id, new CopyLagData('main', $commit, $commits, $files)));
        }

        $lag = $agent->refresh()->copy_lag->getOrThrow();

        $this->assertSame(['c3', 3], [$lag->commit, $lag->commits]);
        $this->assertRaised(
            AgentCopyLagChanged::class,
            static fn (AgentCopyLagChanged $event): bool => $event->hasNewSharedFiles && $event->lag->commit === 'b2',
        );
        $this->assertNotRaised(
            AgentCopyLagChanged::class,
            static fn (AgentCopyLagChanged $event): bool => $event->hasNewSharedFiles && $event->lag->commit !== 'b2',
        );
    }
}
