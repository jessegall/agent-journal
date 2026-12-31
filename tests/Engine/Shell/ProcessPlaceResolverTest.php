<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\FixProcessFiles\FixProcessFilesCommand;
use App\Engine\Shell\Commands\UpdateProcess\UpdateProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessPlaceResolver;
use App\Engine\Shell\ProcessQueue;
use App\Mcp\JournalServer;
use App\Mcp\Tools\StartProcessTool;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Engine\Fixtures\MadeUpPlaceSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\StartsPlacedProcesses;

#[TestSubject(ProcessPlaceResolver::class)]
final class ProcessPlaceResolverTest extends AgentContainerTestCase
{
    use CountsDatabaseQueries;
    use StartsPlacedProcesses;

    public function test_without_a_place_a_named_machine_is_refused_and_no_process_is_made(): void
    {
        $actorId = $this->workingAgent();

        try {
            $this->startOn('Atlas');

            $this->fail();
        } catch (ProcessRefused $refused) {
            $this->assertSame(ProcessRefused::noPlace()->refusal, $refused->refusal);
        }

        $this->assertSame(0, Process::query()->forActor($actorId)->count());
    }

    public function test_a_process_that_names_no_machine_asks_no_query_more_with_a_place_than_without(): void
    {
        $this->workingAgent();

        $this->startProcess();

        $without = $this->queriesOn('processes', $this->startAndFinish(...));

        $this->withMadeUpPlace();

        $with = $this->queriesOn('processes', $this->startAndFinish(...));

        $this->assertCount(count($without), $with);
    }

    public function test_a_made_up_place_takes_a_process_once_its_files_are_stored_and_gives_it_back(): void
    {
        $this->workingAgent();
        $source = $this->withMadeUpPlace();

        $first = $this->startOn('Atlas');
        $second = $this->startOn('Atlas');

        $this->assertSame(ProcessStatus::Queued, $first->status);
        $this->assertSame([], $source->launcher->starts);

        $this->dispatch(new FixProcessFilesCommand($second->id));
        $this->dispatch(new FixProcessFilesCommand($first->id));

        $this->assertSame(ProcessStatus::Running, $this->statusOf($second->id));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($first->id));
        $this->assertSame(1, Process::query()->findOrFail($first->id)->queuePosition());

        $this->dispatch(new FinishProcessCommand($second->id, FinishProcessData::new(0)));

        $this->assertSame(ProcessStatus::Running, $this->statusOf($first->id));
        $this->assertSame(
            [MadeUpPlaceSource::MACHINE, MadeUpPlaceSource::MACHINE],
            array_map(static fn ($start): string => $start->machineId->get(), $source->launcher->starts),
        );
    }

    public function test_a_place_takes_no_slot_of_the_journal(): void
    {
        $this->workingAgent();
        $this->withMadeUpPlace();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $placed = $this->startOn('Atlas');
        $this->dispatch(new FixProcessFilesCommand($placed->id));

        $this->assertSame(ProcessStatus::Running, $this->startProcess()->status);
    }

    public function test_a_machine_that_cannot_take_it_says_why_and_the_process_is_not_made_elsewhere(): void
    {
        $actorId = $this->workingAgent();
        $this->withMadeUpPlace();

        JournalServer::tool(StartProcessTool::class, [
            'name' => 'tests',
            'command' => 'npm test',
            'type' => 'test',
            'machine' => 'Laptop',
        ])->assertHasErrors([MadeUpPlaceSource::REFUSAL]);

        $this->assertSame(0, Process::query()->forActor($actorId)->count());
    }

    public function test_a_server_stays_beside_its_agent_and_a_placed_process_keeps_its_type(): void
    {
        $this->workingAgent();
        $this->withMadeUpPlace();
        $placed = $this->startOn('Atlas');

        try {
            $this->startOn('Atlas', ProcessType::Server);

            $this->fail();
        } catch (ProcessRefused $refused) {
            $this->assertSame(ProcessRefused::staysBeside()->refusal, $refused->refusal);
        }

        $this->expectExceptionObject(ProcessRefused::typeFixed('tests'));

        $this->dispatch(new UpdateProcessCommand($placed->id, UpdateProcessData::new(ProcessType::Server)));
    }

    private function startAndFinish(): void
    {
        $this->dispatch(new FinishProcessCommand($this->startProcess()->id, FinishProcessData::new(0)));
    }

    private function statusOf(string $processId): ProcessStatus
    {
        return Process::query()->findOrFail($processId)->status;
    }
}
