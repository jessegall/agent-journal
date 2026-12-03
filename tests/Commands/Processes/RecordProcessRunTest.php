<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Processes\Dtos\ExecutionContext;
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
        $context = ExecutionContext::inFolder('.');
        $command = new RecordProcessRunCommand('curl http://journal.invalid/', $context, 'refused-admission');

        $admission = $this->journal->runAs('Builder', $command);

        $this->assertFalse($admission->isAllowed());
    }
}
