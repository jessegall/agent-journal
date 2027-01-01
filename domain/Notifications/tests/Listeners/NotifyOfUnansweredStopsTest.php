<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Listeners;

use Domain\Core\Agents\Enums\RequiredAction;
use Domain\Core\Agents\Events\UnansweredStopsPassed;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notifications\Listeners\NotifyOfUnansweredStops;
use Domain\Notifications\Models\Notification;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotifyOfUnansweredStops::class)]
final class NotifyOfUnansweredStopsTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_user_who_waits_is_notified_once_for_a_turn_and_chat(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $passed = new UnansweredStopsPassed(
            $agent->actorId(),
            $user->actorId(),
            'Sales',
            RequiredAction::Answer,
            'unanswered:message:user',
            'message',
        );

        event($passed);
        event($passed);

        $this->assertSame(1, Notification::query()->count());
    }

    public function test_an_agent_that_waits_gets_no_notification(): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $waiting = $this->agentActor();

        event(new UnansweredStopsPassed(
            $agent->actorId(),
            $waiting->actorId(),
            'Sales',
            RequiredAction::Report,
            'unanswered:message:agent',
            'message',
        ));

        $this->assertSame(0, Notification::query()->count());
    }
}
