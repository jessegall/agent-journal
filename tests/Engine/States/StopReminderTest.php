<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\States\ActorState;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StackWalk;
use App\Engine\States\StateResponse;
use App\Engine\States\StopReminder;
use Tests\Engine\Fixtures\BoxNoteState;
use Tests\Engine\Fixtures\BoxReminderState;
use Tests\Engine\Fixtures\BoxValidationState;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\EngineTest;

#[EngineTest(StopReminder::class)]
final class StopReminderTest extends TestDomainTestCase
{
    /**
     * The reminder of an agent that kept nothing.
     */
    private const string KEEP = 'Keep what you learned.';

    /**
     * The reminder of an agent that did not weigh what it kept.
     */
    private const string WEIGH = 'Weigh what you kept.';

    /**
     * The reminder of an agent with a task left.
     */
    private const string FINISH = 'Finish your task.';

    public function test_a_stop_is_refused_with_the_reminders_of_every_topic_at_once(): void
    {
        $response = $this->stop([
            BoxReminderState::reminding('memory', self::KEEP),
            BoxReminderState::reminding('task', self::FINISH),
        ]);

        $this->assertSame(HookDecision::Deny, $response->decision);
        $this->assertSame(self::refusalWith(self::KEEP . "\n" . self::FINISH), $response->reason->get());
    }

    public function test_of_one_topic_only_the_first_reminder_counts(): void
    {
        $response = $this->stop([
            BoxReminderState::reminding('memory', self::KEEP),
            BoxReminderState::reminding('memory', self::WEIGH),
        ]);

        $this->assertSame(self::refusalWith(self::KEEP), $response->reason->get());
    }

    public function test_a_state_that_gives_no_reminders_waits_for_the_next_stop(): void
    {
        $response = $this->stop([
            BoxReminderState::reminding('memory', self::KEEP),
            new BoxValidationState(),
            BoxReminderState::reminding('task', self::FINISH),
        ]);

        $this->assertSame(self::refusalWith(self::KEEP . "\n" . self::FINISH), $response->reason->get());
    }

    public function test_a_state_above_the_reminders_refuses_the_stop_itself(): void
    {
        $response = $this->stop([new BoxValidationState(), BoxReminderState::reminding('memory', self::KEEP)]);

        $this->assertSame(BoxValidationState::STOP_REFUSAL, $response->reason->get());
    }

    public function test_a_stop_without_a_reminder_is_not_refused(): void
    {
        $this->assertNotSame(HookDecision::Deny, $this->stop([new BoxNoteState()])->decision);
    }

    /**
     * The words of a stop refused with the text.
     */
    private static function refusalWith(string $text): string
    {
        return StateResponse::refuseStop($text)->reason->get();
    }

    /**
     * What the states answer to a stop, the top one first.
     *
     * @param  list<ActorState>  $states
     * @return HookResponse
     */
    private function stop(array $states): HookResponse
    {
        $call = new HookCall(
            'Stop',
            [],
            ToolType::Other,
            toolName: new None(),
            shellCall: new None(),
            toolSummary: new None(),
        );

        return $this->app->make(StackWalk::class)->requestStates($states, HookType::StopRequested, $call)->response();
    }
}
