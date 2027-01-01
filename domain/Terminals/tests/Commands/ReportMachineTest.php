<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Machines\Enums\MachineStatus;
use Domain\Machines\Models\Machine;
use Domain\Machines\Resources\MachineResource;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportMachineCommand::class)]
final class ReportMachineTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use OffersMachines;
    use StartsTerminalChats;

    public function test_a_poll_renews_presence_and_keeps_what_the_worker_reported(): void
    {
        $this->actor();
        $machine = $this->connectedMachine();
        $this->travel(2)->minutes();

        $report = $this->machineReading(str_repeat('a', 32));
        $reading = MachineReadingData::validateAndCreate($report);
        $key = $this->machineKey($machine->id);
        $command = new ReportMachineCommand($machine->id, $key, $reading);

        $this->assertSame(MachineStatus::Online, $this->dispatch($command)->status);
        $stored = Machine::findById($machine->id)->get();
        $this->assertSame(['codex'], $stored->drivers);
        $this->assertSame(12000, $stored->free_memory_megabytes);
        $this->assertSame(50000, $stored->free_disk_megabytes);

        $this->travel(2)->minutes();

        $this->assertSame(MachineStatus::Offline, $stored->status());
    }

    public function test_an_idle_machine_counts_its_open_terminals_only_for_what_it_shows(): void
    {
        $this->actor();
        $machine = $this->connectedMachine();

        $queries = $this->queriesOn('driver_runs', fn () => $this->dispatch($this->poll($machine)));

        $this->assertCount(1, $queries);
    }

    public function test_a_second_worker_holds_both_workers_until_its_lease_expires(): void
    {
        $this->actor();
        $machine = $this->connectedMachine();
        $first = $this->machineReading(str_repeat('a', 32));
        $second = $this->machineReading(str_repeat('b', 32));
        $key = $this->machineKey($machine->id);
        $firstReading = MachineReadingData::validateAndCreate($first);
        $secondReading = MachineReadingData::validateAndCreate($second);
        $original = new ReportMachineCommand($machine->id, $key, $firstReading);
        $duplicate = new ReportMachineCommand($machine->id, $key, $secondReading);

        $this->assertSame(MachineStatus::Online, $this->dispatch($original)->status);
        $this->assertSame(MachineStatus::Duplicate, $this->dispatch($duplicate)->status);
        $this->assertSame(MachineStatus::Duplicate, $this->dispatch($original)->status);

        $this->travel(2)->minutes();

        $this->assertSame(MachineStatus::Online, $this->dispatch($original)->status);
    }

    public function test_a_refused_copy_ends_the_run_and_frees_the_machine(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $start = $this->startOnMachine($machine, $parent);
        $started = $this->asActor($parent->actorId, fn () => $this->dispatch($start));
        $agents = $this->domain(AgentsApi::class);
        $parentAgent = $agents->findFirst(AgentFilters::forActors($parent->actorId))->get();
        $childAgent = $agents->findFirst(AgentFilters::forActors($started->agent->actorId))->get();
        $digest = hash('sha256', 'Read the project');
        $this->asActor($parent->actorId, fn () => $agents->assign(
            $parentAgent->id,
            $childAgent->id,
            $started->conversation()->inbox->id,
            'Read the project',
            InboxSubject::of('7'),
            $digest,
            $digest,
            new CodexAccountProvider()->key(),
            'gpt-6-luna',
            'low',
            'worktree',
        ));
        $work = MachineAgent::query()->sole();
        $bundleId = $work->outbound_bundle_id->get();
        $this->dispatch(new RecordProjectBundleCommand($work->project_id, $bundleId));

        $reply = $this->dispatch($this->poll($machine));
        $run = $this->app->make(DriverRunStore::class)->findById($work->run_id)->get();
        $chat = TerminalChat::findById($work->terminal_chat_id)->get();

        $this->assertTrue($run->isEnded);
        $this->assertFalse($chat->is_connected);
        $this->assertSame(0, $reply->room->agents);
        $this->assertSame(MachineAgentState::Refused, $work->refresh()->state);
        $this->assertTrue($work->ended_at->isDefined());

        $this->assertSame(0, $this->dispatch($this->poll($machine))->room->agents);
        $messages = $this->domain(InboxesApi::class)->findMessages(
            MessageFilters::inInbox($started->conversation()->inbox->id),
            new MessageHeaders(),
        );
        $this->assertCount(1, $messages->where('actorId', $started->agent->actorId));
    }

    #[WritesRecords('Completion of file preparation for a reserved machine run')]
    public function test_only_its_machine_can_receive_a_ready_start_and_acknowledge_it(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $other = $this->onlineMachine('Other laptop');
        $start = $this->startOnMachine($machine, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($start));
        $work = MachineAgent::query()->sole();

        $this->assertTrue($this->dispatch($this->poll($machine))->start->isEmpty());

        $work->state = MachineAgentState::Ready;
        $work->save();
        $run = $work->startData();

        $this->assertTrue($this->dispatch($this->poll($other, [$run->session]))->start->isEmpty());
        $this->assertSame($run->session, $this->dispatch($this->poll($machine))->start->get()->session);
        $this->assertSame($run->token, $this->dispatch($this->poll($machine))->start->get()->token);
        $this->assertTrue($this->dispatch($this->poll($machine, [$run->session]))->start->isEmpty());
        $this->assertSame(MachineAgentState::Running, $work->refresh()->state);
    }

    /**
     * @param  MachineResource  $machine
     * @param  list<string>  $started
     * @return ReportMachineCommand
     */
    private function poll(MachineResource $machine, array $started = []): ReportMachineCommand
    {
        $report = $this->machineReading(str_repeat('a', 32));
        $reading = MachineReadingData::validateAndCreate([...$report, 'started' => $started]);
        $key = $this->machineKey($machine->id);

        return new ReportMachineCommand($machine->id, $key, $reading);
    }
}
