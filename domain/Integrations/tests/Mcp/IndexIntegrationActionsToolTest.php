<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Integrations\Mcp\Tools\IndexIntegrationActionsTool;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(IndexIntegrationActionsTool::class)]
final class IndexIntegrationActionsToolTest extends EngineTestCase
{
    use SeedsServices;

    public function test_an_agent_finds_only_what_its_own_profile_offers(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->newActor());
        $reader = $this->newActor();
        $writer = $this->newActor();

        $this->offer($reader, reads: [$this->nameOf($account, 'forecast')]);
        $this->offer($writer, prepares: [$this->nameOf($account, 'createAlert')]);

        $this->asActor($reader, fn () => JournalServer::tool(IndexIntegrationActionsTool::class)
            ->assertSee('"external":true')
            ->assertSee('forecast')
            ->assertSee('"needsApproval":false')
            ->assertDontSee('createAlert'));

        $this->asActor($writer, fn () => JournalServer::tool(IndexIntegrationActionsTool::class, ['words' => 'alert'])
            ->assertSee('createAlert')
            ->assertSee('"needsApproval":true')
            ->assertDontSee('forecast'));
    }

    public function test_an_agent_without_a_profile_or_with_the_tool_refused_finds_nothing(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->newActor());
        $refused = $this->newActor();

        $this->offer($refused, reads: [$this->nameOf($account, 'forecast')], access: [
            'journalTools' => ['tasks_index'],
        ]);

        foreach ([$refused, $this->newActor()] as $agent) {
            $this->asActor($agent, fn () => JournalServer::tool(IndexIntegrationActionsTool::class)
                ->assertSee('"found":0'));
        }
    }
}
