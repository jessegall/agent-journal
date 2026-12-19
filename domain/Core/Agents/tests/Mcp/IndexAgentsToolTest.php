<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Mcp\Tools\IndexAgentsTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[ToolTest(IndexAgentsTool::class)]
final class IndexAgentsToolTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_agents_come_a_page_at_a_time_and_the_terminal_filter_leaves_those_the_journal_runs(): void
    {
        $this->actor();

        $account = $this->codexAccount('Work');
        $older = $this->agentOn($account);
        $newer = $this->agentOn($account);

        JournalServer::tool(IndexAgentsTool::class, ['page_size' => 1])
            ->assertSee(["\"agent\":{$newer->number}", '"total":2'])
            ->assertDontSee("\"agent\":{$older->number}");

        JournalServer::tool(IndexAgentsTool::class, ['filter' => 'journal'])->assertSee('"total":2');
        JournalServer::tool(IndexAgentsTool::class, ['filter' => 'terminal'])->assertSee('"total":0');
    }

    public function test_the_terminal_filter_lists_the_agents_on_the_users_machine_and_the_journal_filter_the_others(): void
    {
        $this->actor();

        $this->agentOn($this->codexAccount('Work'));

        $actors = $this->domain(ActorsApi::class);
        $actor = $actors->findOrFail($actors->create()->id);

        $this->dispatch(
            new CreateAgentCommand(
                $actor->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low'),
            ),
        );

        JournalServer::tool(IndexAgentsTool::class, ['filter' => 'journal'])->assertSee('"total":1');
        JournalServer::tool(IndexAgentsTool::class, ['filter' => 'terminal'])->assertSee('"total":1');
    }
}
