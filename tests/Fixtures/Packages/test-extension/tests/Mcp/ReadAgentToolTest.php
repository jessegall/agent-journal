<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests\Mcp;

use App\Drivers\Claude\TerminalDriver;
use App\Mcp\JournalServer;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\TestExtension\Mcp\Tools\ReadAgentTool;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The tool of an extension that reads what an agent did.
 */
#[TestSubject(ReadAgentTool::class)]
final class ReadAgentToolTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsToolCalls;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_it_says_what_the_agent_did_to_who_may_read_it_alone(): void
    {
        $host = $this->host();
        $user = $this->current()->actor();
        $chatId = $this->inboxWith($user, $host)->id;
        $runId = $this->startChatRun($host, $chatId, driver: TerminalDriver::class);

        $this->play($runId, 'claude', 'subagent start');
        $this->play($runId, 'claude', 'subagent tool call');

        $child = $this->newestChildIn($chatId);

        JournalServer::tool(ReadAgentTool::class, ['agent' => $child->id])
            ->assertHasNoErrors()
            ->assertDontSee(__('test_extension.tools.read_agent.nothing'));

        $stranger = $this->newActor();

        $this->asActor($stranger, static fn () => JournalServer::tool(ReadAgentTool::class, ['agent' => $child->id])
            ->assertSee(__('test_extension.tools.read_agent.nothing')));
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
