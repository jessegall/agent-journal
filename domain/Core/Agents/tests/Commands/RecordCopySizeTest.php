<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\RecordCopySize\RecordCopySizeCommand;
use Domain\Core\Agents\Events\AgentCopySizeChanged;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordCopySizeCommand::class)]
final class RecordCopySizeTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_room_is_kept_until_the_copy_is_gone_and_raised_only_when_it_changed(): void
    {
        $agent = Agent::query()->forActorId($this->agentActor()->actorId())->sole();
        $bytes = 3 * 1024 ** 3;

        $this->recordEvents();
        $this->dispatch(new RecordCopySizeCommand($agent->id, new Some($bytes)));
        $this->dispatch(new RecordCopySizeCommand($agent->id, new Some($bytes)));

        $this->assertSame($bytes, $agent->refresh()->copy_bytes->get());
        $this->assertRaisedTimes(AgentCopySizeChanged::class, 1);

        $this->dispatch(new RecordCopySizeCommand($agent->id, new None()));

        $this->assertTrue($agent->refresh()->copy_bytes->isEmpty());
        $this->assertRaisedTimes(AgentCopySizeChanged::class, 2);
    }
}
