<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\States;

use Domain\Automation\Events\DraftGiven;
use Domain\Automation\States\AutomationRootState;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AutomationRootState::class)]
final class AutomationRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_draft_waits_for_the_next_step_of_its_agent_and_starts_no_other(): void
    {
        Queue::fake([StartWithNotice::class]);

        $actorId = $this->agentActor()->actorId();

        $this->agentActor();

        $held = [];

        Event::listen(AgentNoticeHeld::class, static function (AgentNoticeHeld $event) use (&$held): void {
            $held[] = [$event->actorId, $event->source, $event->text];
        });

        event(new DraftGiven($actorId, 'automation_draft:1', 'Fill in the draft.'));

        $this->assertSame([[$actorId, 'automation_draft:1', 'Fill in the draft.']], $held);
        Queue::assertNotPushed(StartWithNotice::class);
    }
}
