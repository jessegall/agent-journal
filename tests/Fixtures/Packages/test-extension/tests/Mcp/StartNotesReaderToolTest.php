<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Models\Agent;
use Domain\Delegation\Tests\Support\DispatchesAgents;
use Domain\TestExtension\Mcp\Tools\StartNotesReaderTool;
use Domain\TestExtension\TestExtensionDomain;
use Laravel\Mcp\Server\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The tool of an extension that starts a child agent is refused where no agent works.
 */
#[TestSubject(StartNotesReaderTool::class)]
final class StartNotesReaderToolTest extends EngineTestCase
{
    use DispatchesAgents;

    public function test_it_starts_none_for_an_agent_outside_a_run(): void
    {
        $this->actor();

        $arguments = [
            'profile' => $this->readerProfile(),
            'question' => 'What do I buy?',
        ];

        $this->asActor(
            $this->agentActor(),
            static fn (): TestResponse => JournalServer::tool(StartNotesReaderTool::class, $arguments),
        )->assertHasErrors([__('delegation.refused.live_run')]);

        $this->assertSame(0, Agent::query()->whereNotNull('parent_id')->count());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
