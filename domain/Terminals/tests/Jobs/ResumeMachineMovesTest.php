<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Jobs;

use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Machines\Models\Machine;
use Domain\Machines\Resources\MachineResource;
use Domain\Notifications\Models\Notification;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Terminals\Commands\MoveMachineAgent\MoveMachineAgentCommand;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Data\MoveMachineAgentData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Jobs\ResumeMachineMoves;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Domain\Terminals\Tests\Concerns\StoresSnapshots;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CopiesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeMachineMoves::class)]
final class ResumeMachineMovesTest extends EngineTestCase
{
    use CopiesRecords;
    use CountsDatabaseQueries;
    use OffersMachines;
    use StartsTerminalChats;
    use StoresSnapshots;

    public function test_a_round_without_moves_uses_one_indexed_lookup(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $start = $this->startOnMachine($machine, $parent);

        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $this->assertCount(1, $this->queriesOn('machine_agents', $this->resumeMoves(...)));

        $due = MachineAgent::query()->whereNotNull('move')->oldest('updated_at')->limit(20);

        DB::statement('set local enable_seqscan = off');

        $plan = DB::selectOne('explain (format json) '.$due->toSql(), $due->getBindings());

        $this->assertStringContainsString('machine_agents_pending_move_index', $plan->{'QUERY PLAN'});
    }

    public function test_a_move_to_a_machine_that_no_longer_exists_ends_at_once(): void
    {
        $parent = $this->startedChat();
        $old = $this->onlineMachine('Laptop 1');
        $destination = $this->onlineMachine('Laptop 2');
        $start = $this->startOnMachine($old, $parent);

        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $source = MachineAgent::query()->sole();
        $before = $source->refresh()->state;

        $this->dispatch(new MoveMachineAgentCommand($source->id, new MoveMachineAgentData('Laptop 2')));
        $this->loseMachine($destination);

        $this->resumeMoves();
        $this->resumeMoves();

        $this->assertTrue($source->refresh()->move->isEmpty());
        $this->assertSame($before, $source->state);
        $this->assertSame(1, Notification::query()->count());
    }

    public function test_refused_moves_stay_for_a_while_and_never_hold_up_a_later_one(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $this->freezeTime();

        $parent = $this->startedChat();
        $old = $this->onlineMachine('Laptop 1');
        $open = $this->onlineMachine('Laptop 2');
        $closed = $this->onlineMachine('Laptop 3');

        $this->reportRoom($old, $open, $closed);

        $this->copyMove($this->moveNewAgent($old, $closed, $parent), 19);

        $this->travel(1)->seconds();

        $last = $this->moveNewAgent($old, $open, $parent);

        $this->travel(3)->minutes();
        $this->reportRoom($old, $open);
        $this->resumeMoves();

        $this->assertSame(21, MachineAgent::query()->whereNotNull('move')->count());

        $this->travel(1)->minutes();
        $this->reportRoom($old, $open);
        $this->storeSnapshot($last);
        $this->resumeMoves();

        $this->assertSame(MachineAgentState::Stopping, $last->refresh()->state);

        $this->travel(30)->minutes();
        $this->reportRoom($old, $open);

        $this->resumeMoves();
        $this->resumeMoves();

        $this->assertSame(20, Notification::query()->count());
    }

    /**
     * Runs the job as the scheduler does each minute.
     */
    private function resumeMoves(): void
    {
        $this->app->call([new ResumeMachineMoves(), 'handle']);
    }

    /**
     * Lets each machine check in with room for many agents.
     */
    private function reportRoom(MachineResource ...$machines): void
    {
        foreach ($machines as $machine) {
            $report = [...$this->machineReading(str_repeat('a', 32)), 'agentsAtOnce' => 100];
            $reading = MachineReadingData::validateAndCreate($report);

            $this->dispatch(new ReportMachineCommand($machine->id, $this->machineKey($machine->id), $reading));
        }
    }

    /**
     * A new agent on the source machine that was asked to move to the other one.
     */
    private function moveNewAgent(
        MachineResource $source,
        MachineResource $destination,
        DriverRunContract $parent,
    ): MachineAgent {
        $start = $this->startOnMachine($source, $parent);

        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $agent = MachineAgent::query()->latest('id')->firstOrFail();
        $data = new MoveMachineAgentData($destination->name->get());

        $this->dispatch(new MoveMachineAgentCommand($agent->id, $data));

        return $agent;
    }

    /**
     * As many more agents that were asked for the same move, each with a chat and a run of its own.
     */
    #[WritesRecords('more moves than one round takes, each of which would start an agent')]
    private function copyMove(MachineAgent $agent, int $count): void
    {
        $chat = TerminalChat::query()->findOrFail($agent->terminal_chat_id);
        $ownIds = ['agent_actor_id', 'start_code', 'continue_code'];

        $actorIds = $this->copyRecord('actors', $chat->agent_actor_id, $count);
        $chatIds = $this->copyRecord('terminal_chats', $chat->id, $count, $ownIds);
        $copyIds = $this->copyRecord('machine_agents', $agent->id, $count, ['run_id']);

        foreach (MachineAgent::query()->whereKey($copyIds)->get() as $at => $copy) {
            $own = ['driver_run_id' => $copy->run_id, 'agent_actor_id' => $actorIds[$at]];

            TerminalChat::query()->whereKey($chatIds[$at])->update($own);
            MachineAgent::query()->whereKey($copy->id)->update(['terminal_chat_id' => $chatIds[$at]]);
        }
    }

    /**
     * Takes the machine away without ending the moves to it, as a removal did before it ended them.
     */
    #[WritesRecords('a move to a machine that was removed before a removal ended its moves')]
    private function loseMachine(MachineResource $machine): void
    {
        Machine::query()->whereKey($machine->id)->delete();
    }
}
