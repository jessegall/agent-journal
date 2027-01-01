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
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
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

        $due = TerminalChat::query()->goneAt(now(), false)->oldest('connected_until')->limit(100)->select('id');
        DB::statement('set local enable_seqscan = off');
        $plan = DB::selectOne('explain (format json) '.$due->toSql(), $due->getBindings());

        $this->assertStringContainsString('terminal_chats_connected_until_index', $plan->{'QUERY PLAN'});
    }

    #[WritesRecords('A run that ended without its event reaching the chat, which no command leaves behind.')]
    public function test_a_chat_left_connected_on_an_ended_run_is_closed_and_not_found_again(): void
    {
        $run = $this->startedChat();

        DB::table('driver_runs')->where('id', $run->id)->update(['is_ended' => true]);

        $this->travel(TerminalChat::RETURN_MINUTES + 10)->minutes();
        $round = fn () => $this->app->call([new EndQuietTerminalRun(), 'handle']);
        $this->passMinutesWithJournal(TerminalChat::RETURN_MINUTES);
        $round();

        $this->assertFalse(TerminalChat::query()->forRun($run->id)->connected()->exists());
        $this->assertSame([], $this->queriesOn('driver_runs', $round));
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

    #[WritesRecords('more quiet machines and unreported runs than commands make in one test')]
    public function test_rounds_reach_a_waiting_run_behind_idle_quiet_machines_and_runs_on_active_ones(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $start = $this->startOnMachine($machine, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($start));
        $work = MachineAgent::query()->sole();
        $this->passMinutesWithJournal(10);
        $this->seedIdleMachinesAndActiveRuns($work->machine_id, $work->id, 150);
        $round = fn () => $this->app->call([new EndQuietTerminalRun(), 'handle']);

        $round();

        $this->assertTrue($work->refresh()->wait_reported_at->isEmpty());

        $round();
        $round();

        $this->assertTrue($work->refresh()->wait_reported_at->isDefined());
        $this->assertSame(1, MachineAgent::query()->whereNotNull('wait_reported_at')->count());
    }

    /**
     * Copies of the quiet machine with nothing to do, and runs on a machine that is online, all before the real run.
     */
    #[WritesRecords('More machines and runs than a test has time to make.')]
    private function seedIdleMachinesAndActiveRuns(string $machineId, string $runId, int $runCount): void
    {
        $machine = (array) DB::table('machines')->where('id', $machineId)->first();
        $run = (array) DB::table('machine_agents')->where('id', $runId)->first();
        $machines = [];
        $runs = [];

        foreach (range(1, 501) as $offset) {
            $machines[] = array_replace($machine, [
                'id' => sprintf('%026d', $offset),
                'name' => sprintf('a%04d', $offset),
                'key_digest' => hash('sha256', "key {$offset}"),
            ]);
        }

        $activeId = sprintf('%026d', 501);
        $machines[500]['seen_until'] = now()->addDay();

        foreach (range(1, $runCount) as $offset) {
            $runs[] = array_replace($run, [
                'id' => sprintf('%026d', $offset),
                'run_id' => strtolower((string) Str::ulid()),
                'machine_id' => $activeId,
            ]);
        }

        DB::table('machines')->insert($machines);
        DB::table('machine_agents')->insert($runs);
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
