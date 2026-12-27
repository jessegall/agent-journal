<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Models\Process;
use App\Mcp\JournalServer;
use App\Mcp\Tools\UpdateProcessTool;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(UpdateProcessTool::class)]
final class UpdateProcessToolTest extends AgentContainerTestCase
{
    public function test_an_agent_says_that_its_process_is_a_server(): void
    {
        $this->workingAgent();

        $process = $this->startProcess();

        JournalServer::tool(UpdateProcessTool::class, [
            'process' => "process:{$process->number->get()}",
            'type' => 'server',
        ])->assertHasNoErrors();

        $this->assertSame(ProcessType::Server, Process::query()->findOrFail($process->id)->type);
    }
}
