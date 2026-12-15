<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Scripts\Mcp\Tools\CreateScriptTestRunTool;
use Domain\Scripts\Tests\Support\SeedsScripts;

#[ToolTest(CreateScriptTestRunTool::class)]
final class CreateScriptTestRunToolTest extends EngineTestCase
{
    use SeedsScripts;

    public function test_an_agent_tests_a_script_and_reads_what_came_of_it(): void
    {
        $this->actor();

        JournalServer::tool(CreateScriptTestRunTool::class, [
            'script' => $this->script()->id,
            'cases' => [
                $this->greetingCase(),
            ],
        ])
            ->assertHasNoErrors()
            ->assertSee(self::GREETING)
            ->assertSee('"passed":1');
    }

    public function test_a_run_without_cases_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(CreateScriptTestRunTool::class, [
            'script' => $this->script()->id,
            'cases' => [],
        ])->assertHasErrors();
    }
}
