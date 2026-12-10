<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Deprecated\Processes\Data\AdmittedProcessRunData;
use App\Deprecated\Processes\Data\ProcessRefusalData;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Events\UnknownShellCommandAdmitted;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(RecordProcessRunCommand::class)]
final class RecordProcessRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_shared_command_returns_the_refused_admission_of_a_key_used_for_another_line(): void
    {
        $this->journal->owner()->agent('Builder');
        $this->journal->runAs(
            'Builder',
            new RecordProcessRunCommand(line: 'cat composer.json', dialect: ShellDialect::Bash, folder: '.', requestKey: 'one-key', projectSelectionKey: ProjectSelection::all()->key()),
        );
        $command = new RecordProcessRunCommand(
            line: 'cat package.json',
            dialect: ShellDialect::Bash,
            folder: '.',
            requestKey: 'one-key',
            projectSelectionKey: ProjectSelection::all()->key(),
        );

        $admission = $this->journal->runAs('Builder', $command)->get();

        $this->assertInstanceOf(ProcessRefusalData::class, $admission->outcome);
    }

    public function test_a_program_no_rule_knows_runs_as_an_unknown_command_its_agent_must_classify(): void
    {
        $this->journal->owner()->agent('Builder')->observeEvents(UnknownShellCommandAdmitted::class);
        $command = new RecordProcessRunCommand(
            line: 'acme-counter --count 15 | wc -l',
            dialect: ShellDialect::Bash,
            folder: '.',
            requestKey: 'unknown-program',
            projectSelectionKey: ProjectSelection::all()->key(),
        );

        $admission = $this->journal->runAs('Builder', $command)->get();

        $this->assertNotInstanceOf(ProcessRefusalData::class, $admission->outcome);
        $this->journal->assertEvent(
            UnknownShellCommandAdmitted::class,
            fn (UnknownShellCommandAdmitted $ran) => $ran->programs === ['acme-counter'],
        );
    }

    public function test_a_program_the_project_classified_runs_with_nothing_left_to_classify(): void
    {
        $this->journal->owner()->agent('Builder')->observeEvents(UnknownShellCommandAdmitted::class);
        $this->journal->runAs(
            'Builder',
            new ClassifyShellCommandCommand(program: 'acme-counter', group: ShellCommandGroup::Script, projectSelectionKey: ProjectSelection::all()->key()),
        );
        $command = new RecordProcessRunCommand(
            line: 'acme-counter --count 15',
            dialect: ShellDialect::Bash,
            folder: '.',
            requestKey: 'classified-program',
            projectSelectionKey: ProjectSelection::all()->key(),
        );

        $this->journal->runAs('Builder', $command);

        $this->journal->assertEventCount(UnknownShellCommandAdmitted::class, 0);
    }

    public function test_a_word_known_only_when_the_line_runs_is_admitted_to_run_as_given(): void
    {
        $this->journal->owner()->agent('Builder');
        $command = new RecordProcessRunCommand(
            line: '"$TOOL" --count 15',
            dialect: ShellDialect::Bash,
            folder: '.',
            requestKey: 'dynamic-word',
            projectSelectionKey: ProjectSelection::all()->key(),
        );

        $admission = $this->journal->runAs('Builder', $command)->get();

        $this->assertNotInstanceOf(ProcessRefusalData::class, $admission->outcome);
    }

    public function test_the_same_call_with_the_same_key_replies_the_same_run(): void
    {
        $this->journal->owner()->agent('Builder');

        $first = $this->recordedRunId('cat composer.json', base_path(), 'key-1');
        $again = $this->recordedRunId('cat composer.json', base_path(), 'key-1');

        $this->assertSame([$first, 1], [$again, ProcessRun::query()->withoutGlobalScopes()->count()]);
    }

    public function test_the_same_key_in_another_folder_is_refused_as_another_call(): void
    {
        $this->journal->owner()->agent('Builder');
        $this->recordedRunId('cat composer.json', base_path(), 'key-1');

        $this->assertInstanceOf(ProcessRefusalData::class, $this->outcomeOf('cat composer.json', base_path('app'), 'key-1'));
    }

    public function test_the_stored_digest_seals_the_whole_plan(): void
    {
        $this->journal->owner()->agent('Builder');

        $run = ProcessRun::query()->withoutGlobalScopes()->findOrFail($this->recordedRunId('cat composer.json', base_path(), 'key-1'));

        $this->assertSame($run->plan->canonicalDigest(), $run->plan_digest);
        $this->assertNotSame($run->plan->treeDigest, $run->plan_digest);
    }

    public function test_a_claimed_run_has_not_started_until_its_first_segment_spawns(): void
    {
        $this->journal->owner()->agent('Builder');
        $run = ProcessRun::query()->withoutGlobalScopes()->findOrFail($this->recordedRunId('cat composer.json', base_path(), 'key-1'));
        $run->consumeFor('runner-key', (string) config('app.key'));
        $claimed = $run->fresh()?->started_at;
        $run->recordSpawn();

        $this->assertSame([null, true], [$claimed, $run->fresh()?->started_at !== null]);
    }

    public function test_a_command_that_can_outlast_its_wait_needs_capacity_the_disk_reports(): void
    {
        $this->journal->owner()->agent('Builder');
        // A root under a file can never be made, so the disk cannot say how much room it has.
        config(['filesystems.disks.process-output.root' => base_path('composer.json/output')]);

        $timed = $this->outcomeOf('php artisan test', base_path(), 'timed');
        $foreground = $this->outcomeOf('cat composer.json', base_path(), 'foreground');

        $this->assertInstanceOf(ProcessRefusalData::class, $timed);
        $this->assertNotInstanceOf(ProcessRefusalData::class, $foreground);
    }

    private function outcomeOf(string $line, string $folder, string $key): AdmittedProcessRunData|ProcessRefusalData
    {
        $command = new RecordProcessRunCommand(line: $line, dialect: ShellDialect::Bash, folder: $folder, requestKey: $key, projectSelectionKey: ProjectSelection::all()->key());

        return $this->journal->runAs('Builder', $command)->get()->outcome;
    }

    private function recordedRunId(string $line, string $folder, string $key): string
    {
        $outcome = $this->outcomeOf($line, $folder, $key);
        $this->assertInstanceOf(AdmittedProcessRunData::class, $outcome);

        return $outcome->runId;
    }
}
