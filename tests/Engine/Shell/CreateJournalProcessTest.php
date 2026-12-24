<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use App\Engine\Shell\Data\CreateJournalProcessData;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Facades\Schema;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(CreateJournalProcessCommand::class)]
final class CreateJournalProcessTest extends AgentContainerTestCase
{
    public function test_work_gets_one_process_without_a_run_for_who_set_it_off(): void
    {
        $actorId = $this->actor()->actorId();

        $this->createFor($actorId, 'first');
        $this->createFor($actorId, 'first');
        $this->createFor($actorId, 'second');

        $processes = Process::query()->oldest('number')->get();

        $this->assertSame(['first', 'second'], $processes->pluck('command')->all());
        $this->assertTrue($processes->first()->run_id->isEmpty());
        $this->assertSame($actorId, $processes->first()->actor_id);
    }

    public function test_work_that_no_domain_does_ends_and_holds_no_turn(): void
    {
        $this->createFor($this->actor()->actorId(), 'first');

        $process = Process::query()->sole();

        $this->assertSame(ProcessStatus::Finished, $process->status);
        $this->assertSame(StartProcess::NOT_STARTED, $process->exit_code->get());
    }

    public function test_the_upgrade_keeps_the_processes_of_agents_and_its_way_back_gives_them_their_driver(): void
    {
        $agentId = $this->workingAgent();
        $ofAgent = $this->asActor($agentId, fn (): string => $this->startProcess()->id);

        $this->createFor($agentId, 'first');

        $migration = require base_path(
            'app/Engine/Shell/migrations/2027_01_18_100000_let_the_journal_run_processes.php',
        );

        $migration->down();

        $this->assertTrue(Schema::hasColumn('processes', 'driver'));
        $this->assertSame([$ofAgent], Process::query()->pluck('id')->all());

        $migration->up();

        $this->assertTrue(Process::query()->findOrFail($ofAgent)->run_id->isDefined());
    }

    /**
     * Puts work on a record in the line for the actor, with the name as its command.
     */
    private function createFor(string $actorId, string $name): void
    {
        $work = RecordReference::to(Process::class, $name);

        $this->dispatch(new CreateJournalProcessCommand(CreateJournalProcessData::new($work, $actorId, $name, $name)));
    }
}
