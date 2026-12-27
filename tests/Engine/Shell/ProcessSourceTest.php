<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use App\Engine\Shell\Commands\CreateNativeProcess\CreateNativeProcessCommand;
use App\Engine\Shell\Data\CreateJournalProcessData;
use App\Engine\Shell\Enums\ProcessSource;
use App\Engine\Shell\Models\Process;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(ProcessSource::class)]
final class ProcessSourceTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_a_process_keeps_where_it_came_from(): void
    {
        $this->assertSame($this->startOfEachSource(), Process::query()->orderBy('id')->pluck('source', 'id')->all());
    }

    #[WritesRecords('a command in the foreground that has a name, which nothing gives it today')]
    public function test_a_command_in_the_foreground_stays_there_when_it_has_a_name(): void
    {
        $this->workingAgent();

        $runId = $this->runId();

        $this->recordShellHook($runId, 'PreToolUse', ['tool_use_id' => 'one'], 'npm test');

        Process::query()->update(['name' => 'Tests']);

        $process = Process::query()->sole();

        $this->assertSame('Tests', $process->name->get());
        $this->assertFalse($process->isInBackground());
        $this->assertTrue(Process::query()->runningInForegroundOf($runId)->exists());
        $this->assertFalse(Process::query()->runningInBackground()->exists());
        $this->assertFalse(Process::query()->pendingInBackground()->exists());
        $this->assertFalse(Process::query()->usingQueueSlot()->exists());
        $this->assertFalse(Process::query()->startedByTool()->exists());
    }

    public function test_the_upgrade_fills_it_for_the_processes_there_are(): void
    {
        $sources = $this->startOfEachSource();
        $migration = $this->migration();

        $migration->down();
        $migration->up();

        $this->assertSame($sources, Process::query()->orderBy('id')->pluck('source', 'id')->all());
        $this->assertSame('shell', DB::table('processes')->where('id', array_key_first($sources))->value('source'));
    }

    /**
     * Starts a process of each source, and gives the sources by the ids of the processes.
     *
     * @return array<string, ProcessSource>
     */
    private function startOfEachSource(): array
    {
        Queue::fake();

        $actorId = $this->workingAgent();
        $runId = $this->runId();

        $this->recordShellHook($runId, 'PreToolUse', ['tool_use_id' => 'one'], 'ls');

        $shellId = Process::query()->sole()->id;
        $movedId = $this->moveCommandToBackground($runId)->id;

        $this->dispatch(new CreateNativeProcessCommand($runId, $this->requestShellOfNative($runId)));

        $nativeId = Process::query()->latest('id')->firstOrFail()->id;
        $toolId = $this->startProcess()->id;

        $work = RecordReference::to(Process::class, 'first');

        $this->dispatch(new CreateJournalProcessCommand(CreateJournalProcessData::new($work, $actorId, 'Build', 'build')));

        $journalId = Process::query()->latest('id')->firstOrFail()->id;

        return [
            $shellId => ProcessSource::Shell,
            $movedId => ProcessSource::Moved,
            $nativeId => ProcessSource::Moved,
            $toolId => ProcessSource::Tool,
            $journalId => ProcessSource::Journal,
        ];
    }

    /**
     * The run the agent works in.
     */
    private function runId(): string
    {
        return DriverRun::query()->issuedToken('run-token')->firstOrFail()->id;
    }

    /**
     * The migration that adds the column.
     */
    private function migration(): Migration
    {
        return require base_path('app/Engine/Shell/migrations/2027_02_02_120000_keep_where_a_process_came_from.php');
    }
}
