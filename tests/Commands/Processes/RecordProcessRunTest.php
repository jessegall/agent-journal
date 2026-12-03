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
}
