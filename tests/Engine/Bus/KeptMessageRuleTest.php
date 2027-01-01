<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\KeptMessageRule;
use App\Engine\Domains\RequestContainerListener;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Events\ProcessStarted;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\States\Commands\MarkToolCardsStale\MarkToolCardsStaleCommand;
use App\Engine\States\Jobs\RenewStaleCards;
use App\Engine\States\Listeners\DeliverEventToStateStack;
use Domain\Core\Agents\Events\RequiredGoalsChanged;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Notes\Events\NoteUpdated;
use Domain\Skills\Commands\RecordSkillReading\RecordSkillReadingCommand;
use Domain\Tasks\Events\TaskUpdated;
use Illuminate\Support\Facades\Event;
use Tests\Engine\Bus\Fixtures\DrawnMark;
use Tests\Engine\Bus\Fixtures\RealWork;
use Tests\Engine\Bus\Fixtures\UnreadEvent;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeptMessageRule::class)]
final class KeptMessageRuleTest extends EngineTestCase
{
    public function test_a_command_and_a_job_are_kept_unless_they_only_draw_something(): void
    {
        $this->assertTrue($this->isKept(MarkToolCardsStaleCommand::class));
        $this->assertTrue($this->isKept(RenewStaleCards::class));
        $this->assertFalse($this->isKept(RecordSkillReadingCommand::class));
    }

    public function test_an_event_is_kept_once_a_listener_does_more_than_draw(): void
    {
        $this->assertFalse($this->isKept(UnreadEvent::class));

        Event::listen(UnreadEvent::class, RequestContainerListener::for(DrawnMark::class));

        $this->assertFalse($this->isKept(UnreadEvent::class));

        Event::listen(UnreadEvent::class, RequestContainerListener::for(RealWork::class));

        $this->assertTrue($this->isKept(UnreadEvent::class));
    }

    public function test_what_agents_and_their_work_wait_for_survives_a_stop_and_what_only_pages_show_does_not(): void
    {
        foreach ([HookCalled::class, DriverRunEnded::class, MessageCreated::class, TaskUpdated::class] as $event) {
            $this->assertTrue($this->isKept($event), $event);
        }

        foreach ([ProcessStarted::class, ShellSegmentStarted::class, NoteUpdated::class] as $event) {
            $this->assertFalse($this->isKept($event), $event);
        }
    }

    public function test_an_event_its_own_stack_had_already_is_kept_only_for_a_listener_outside_the_states(): void
    {
        $passedBy = [DeliverEventToStateStack::class];
        $rule = $this->app->build(KeptMessageRule::class);

        $this->assertTrue($rule->mustSurvive(RequiredGoalsChanged::class));
        $this->assertFalse($rule->mustSurvive(RequiredGoalsChanged::class, $passedBy));

        Event::listen(RequiredGoalsChanged::class, RequestContainerListener::for(RealWork::class));

        $listening = $this->app->build(KeptMessageRule::class);

        $this->assertTrue($listening->mustSurvive(RequiredGoalsChanged::class, $passedBy));
    }

    /**
     * Whether a rule that reads the listeners there are now keeps the message.
     *
     * @param  class-string<BusMessage>  $message
     * @return bool
     */
    private function isKept(string $message): bool
    {
        return $this->app->build(KeptMessageRule::class)->mustSurvive($message);
    }
}
