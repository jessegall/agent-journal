<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Notifications\Events\NotificationCreated;
use Domain\Notifications\Models\Notification;
use Domain\Profiles\States\ValidateChangesState;
use Domain\Profiles\Tests\Support\DrivesProfiledAgent;
use Override;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(ValidateChangesState::class)]
final class ValidateChangesStateTest extends EngineTestCase
{
    use DrivesProfiledAgent;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->agent = $this->agentActor();
    }

    public function test_an_agent_that_changed_nothing_or_has_no_requirements_stops_at_once(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS]]);

        $withoutChanges = $this->stop();

        $this->putOnProfile([]);

        $this->changeFile();

        $withoutRequirements = $this->stop();

        $this->assertSame([HookDecision::Neutral, HookDecision::Neutral], [
            $withoutRequirements->decision,
            $withoutChanges->decision,
        ]);
    }

    public function test_a_stop_after_a_change_is_refused_with_the_requirements_that_have_not_passed(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS, self::STYLE]]);
        $this->changeFile();
        $this->runCommand(self::TESTS['command'], 0);

        $refused = $this->stop();

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertStringContainsString(self::STYLE['command'], $refused->reason->get());
        $this->assertStringNotContainsString(self::TESTS['command'], $refused->reason->get());
    }

    public function test_the_agent_stops_once_every_requirement_passed(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS, self::STYLE]]);
        $this->changeFile();

        $this->runCommand(self::TESTS['command'], 0);
        $this->runCommand(self::STYLE['command'], 0);

        $this->assertSame(HookDecision::Neutral, $this->stop()->decision);
    }

    public function test_a_failed_requirement_and_one_another_actor_or_a_native_subagent_ran_do_not_count(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS]]);
        $this->changeFile();

        $this->runCommand(self::TESTS['command'], 1);
        $this->runCommand(self::TESTS['command'], 0, $this->agentActor());
        $this->runCommand(self::TESTS['command'], 0, isOfSubagent: true);

        $this->assertSame(HookDecision::Deny, $this->stop()->decision);
    }

    public function test_a_change_makes_every_requirement_due_again(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS]]);
        $this->changeFile();
        $this->runCommand(self::TESTS['command'], 0);
        $this->recordChange();

        $this->assertSame(HookDecision::Deny, $this->stop()->decision);
    }

    public function test_the_newer_of_a_change_and_a_wait_answers_the_stop(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS]]);
        $this->startWait('01JSEGMENTAAAAAAAAAAAAAAAA');
        $this->changeFile();

        $afterTheChange = $this->stop();

        $this->startWait('01JSEGMENTBBBBBBBBBBBBBBBB');

        $afterTheWait = $this->stop();

        $this->assertSame([HookDecision::Deny, HookDecision::Allow], [
            $afterTheChange->decision,
            $afterTheWait->decision,
        ]);
    }

    public function test_after_three_refused_stops_the_agent_stops_and_the_owner_of_the_profile_is_notified(): void
    {
        $profile = $this->putOnProfile(['requirements' => [self::TESTS]]);

        $this->recordEvents();

        $this->changeFile();

        $decisions = array_map(fn (): HookDecision => $this->stop()->decision, range(1, 5));

        $this->assertSame([
            HookDecision::Deny,
            HookDecision::Deny,
            HookDecision::Deny,
            HookDecision::Neutral,
            HookDecision::Neutral,
        ], $decisions);

        $notificationId = '';

        $this->assertRaised(NotificationCreated::class, function (
            NotificationCreated $event,
        ) use (&$notificationId): bool {
            $notificationId = $event->notificationId;

            return true;
        });

        $notification = Notification::query()->findOrFail($notificationId)->asResource();

        $this->assertSame($profile->actorId, $notification->recipient);
        $this->assertStringContainsString($profile->name, $notification->text);
        $this->assertStringContainsString(self::TESTS['name'], $notification->text);
    }

    /**
     * The agent waits for the command of the segment.
     */
    private function startWait(string $segmentId): void
    {
        $actorId = $this->agent->actorId();
        $event = new AgentWaitStarted($actorId, $segmentId, self::TESTS['name']);

        $this->dispatch(new ListenEventCommand($actorId, $event));
    }

    public function test_the_checks_go_on_until_the_stop_that_gives_up_goes_through(): void
    {
        $this->putOnProfile(['requirements' => [self::TESTS]]);

        $state = $this->app->make(ValidateChangesState::class);
        $state->actorId = $this->agent->actorId();
        $state->refusedStops = 3;

        $stop = new HookCall('Stop', [], ToolType::Other);

        [$answer] = iterator_to_array($state->onStopRequested($stop), false);

        $this->assertInstanceOf(OnDelivery::class, $answer);
        $this->assertFalse($state->isFinished());

        ($answer->commit)();

        $this->assertTrue($state->isFinished());
        $this->assertSame(1, Notification::query()->count());
    }
}
