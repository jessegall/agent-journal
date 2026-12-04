<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Enums\ShellDialect;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(RecordProcessRunCommand::class)]
final class RecordProcessRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_shared_command_returns_the_refused_admission(): void
    {
        $this->journal->owner()->agent('Builder');
        $command = new RecordProcessRunCommand(
            'echo "',
            ShellDialect::Bash,
            '.',
            'refused-admission',
        );

        $admission = $this->journal->runAs('Builder', $command);

        $this->assertInstanceOf(ProcessRefusalData::class, $admission->outcome);
    }

    public function test_a_program_no_rule_knows_runs_as_an_unknown_command(): void
    {
        $this->journal->owner()->agent('Builder');
        $command = new RecordProcessRunCommand('acme-counter --count 15', ShellDialect::Bash, '.', 'unknown-program');

        $admission = $this->journal->runAs('Builder', $command);

        $this->assertNotInstanceOf(ProcessRefusalData::class, $admission->outcome);
    }

    public function test_a_word_known_only_when_the_line_runs_is_still_refused(): void
    {
        $this->journal->owner()->agent('Builder');
        $command = new RecordProcessRunCommand('"$TOOL" --count 15', ShellDialect::Bash, '.', 'dynamic-word');

        $admission = $this->journal->runAs('Builder', $command);

        $this->assertInstanceOf(ProcessRefusalData::class, $admission->outcome);
    }
}
