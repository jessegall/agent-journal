<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\InboxSubject;
use Domain\JournalLinks\Listeners\StopGuestWorkAtTurnEnd;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(StopGuestWorkAtTurnEnd::class)]
final class StopGuestWorkAtTurnEndTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsGuestChats;

    public function test_the_end_of_a_turn_in_a_chat_without_a_guest_link_asks_nothing_about_guests(): void
    {
        $this->startGuestChat();
        $listener = $this->app->make(StopGuestWorkAtTurnEnd::class);
        $end = fn () => $listener->handle($this->turnEnd());

        $end();

        $this->assertSame([], $this->queriesOn('journal_guest_links', $end));
    }

    public function test_work_stops_showing_when_the_turn_ends_without_an_answer(): void
    {
        $this->startGuestChat();
        $this->joinGuest();
        $this->typed('When is lunch?');
        $this->assertDatabaseHas('journal_guest_links', ['is_working' => true]);

        $this->app->make(StopGuestWorkAtTurnEnd::class)->handle($this->turnEnd());

        $this->assertDatabaseHas('journal_guest_links', ['is_working' => false]);
    }

    /**
     * The stop of a turn of the agent in the chat.
     */
    private function turnEnd(): HookCalled
    {
        return new HookCalled(
            'run',
            $this->agent->actorId(),
            InboxSubject::of($this->inboxId),
            HookType::StopRequested->value,
            'hook',
            HookDecision::Neutral,
            wasStopped: false,
            changesContext: false,
            changesTurn: true,
        );
    }
}
