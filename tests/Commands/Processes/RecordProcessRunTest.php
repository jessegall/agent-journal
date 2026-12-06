<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Enums\ShellDialect;
use App\Processes\Events\UnknownShellCommandAdmitted;
use App\Shell\Commands\ClassifyShellCommand\ClassifyShellCommandCommand;
use App\Shell\Enums\ShellCommandGroup;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(RecordProcessRunCommand::class)]
final class RecordProcessRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_shared_command_returns_the_refused_admission_of_a_key_used_for_another_line(): void
    {
        $this->journal->owner()->agent('Builder');
        $this->journal->runAs(
            'Builder',
            new RecordProcessRunCommand(line: 'cat composer.json', dialect: ShellDialect::Bash, folder: '.', requestKey: 'one-key'),
        );
        $command = new RecordProcessRunCommand(
            line: 'cat package.json',
            dialect: ShellDialect::Bash,
            folder: '.',
            requestKey: 'one-key',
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
            new ClassifyShellCommandCommand(program: 'acme-counter', group: ShellCommandGroup::Script),
        );
        $command = new RecordProcessRunCommand(
            line: 'acme-counter --count 15',
            dialect: ShellDialect::Bash,
            folder: '.',
            requestKey: 'classified-program',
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
        );

        $admission = $this->journal->runAs('Builder', $command)->get();

        $this->assertNotInstanceOf(ProcessRefusalData::class, $admission->outcome);
    }
}
