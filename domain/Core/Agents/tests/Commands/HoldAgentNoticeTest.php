<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Events\AgentNoticeHeld;

#[CommandTest(HoldAgentNoticeCommand::class)]
final class HoldAgentNoticeTest extends EngineTestCase
{
    public function test_the_notice_is_raised_for_the_actor(): void
    {
        $actorId = $this->actor()->getKey();

        $this->recordEvents();

        $data = HoldAgentNoticeData::from([
            'source' => 'message:01JA',
            'text' => 'Read your messages.',
        ]);

        $this->dispatch(new HoldAgentNoticeCommand($actorId, $data));

        $this->assertRaised(AgentNoticeHeld::class, fn (AgentNoticeHeld $event) => $event->actorId === $actorId && $event->source === 'message:01JA');
    }
}
