<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Jobs;

use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Jobs\EndQuietTerminalRun;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalExpiryClock;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(EndQuietTerminalRun::class)]
final class EndQuietTerminalRunTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use OffersMachines;
    use StartsTerminalChats;

    public function test_a_round_without_due_chats_uses_one_indexed_lookup(): void
    {
        $this->startedChat();

        $run = fn () => $this->app->call([new EndQuietTerminalRun(), 'handle']);
        $this->assertCount(1, $this->queriesOn('terminal_chats', $run));

        $due = TerminalChat::query()->goneAt(now(), false)->oldest('id')->limit(100)->select('id');
        DB::statement('set local enable_seqscan = off');
        $plan = DB::selectOne('explain (format json) '.$due->toSql(), $due->getBindings());

        $this->assertStringContainsString('terminal_chats_connected_until_index', $plan->{'QUERY PLAN'});
    }

    public function test_a_quiet_chat_gets_time_to_come_back_and_goes_offline_once_its_terminal_is_gone(): void
    {
        $run = $this->startedChat();

        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);

        $this->passMinutesWithJournal(TerminalChat::QUIET_MINUTES + 1);

        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);
        $this->assertFalse(TerminalChat::query()->forRun($run->id)->firstOrFail()->isOpen());

        $this->passMinutesWithJournal(TerminalChat::RETURN_MINUTES);

        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_ended);
        $this->assertFalse(TerminalChat::query()->forRun($run->id)->firstOrFail()->is_connected);
    }

    public function test_a_quiet_machine_waits_after_two_minutes_and_keeps_its_run_through_the_night(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $start = $this->startOnMachine($machine, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($start));
        $work = MachineAgent::query()->sole();
        $chat = TerminalChat::query()->forRun($work->run_id)->sole();
        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->passMinutesWithJournal(2);

        $this->assertFalse($chat->refresh()->isOpen());
        $this->assertTrue($work->refresh()->wait_reported_at->isEmpty());

        $this->passMinutesWithJournal(8);
        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertTrue($work->refresh()->wait_reported_at->isDefined());
        $this->travel(8)->hours();
        $this->dispatch(new EndQuietTerminalRunCommand($chat->id));

        $this->assertFalse(DriverRun::query()->findOrFail($work->run_id)->is_ended);
    }

    public function test_the_journal_gives_terminal_runs_their_time_again_after_it_was_away(): void
    {
        $run = $this->startedChat();
        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->travel(8)->hours();
        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertFalse(DriverRun::query()->findOrFail($run->id)->is_ended);

        $this->passMinutesWithJournal(TerminalChat::RETURN_MINUTES);
        $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->is_ended);
    }

    /**
     * Advances the clock as a Journal that continues to check presence.
     */
    private function passMinutesWithJournal(int $minutes): void
    {
        $clock = $this->domain(TerminalExpiryClock::class);

        for ($i = 0; $i < $minutes; $i++) {
            $this->travel(1)->minute();
            $clock->tick();
        }
    }
}
