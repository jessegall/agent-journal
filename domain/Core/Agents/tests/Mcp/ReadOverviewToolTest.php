<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadOverviewTool::class)]
final class ReadOverviewToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_an_agent_with_nothing_to_know_only_reads_what_to_do_next(): void
    {
        $this->actor();

        $this->asActor(
            $this->agentActor(),
            fn () => JournalServer::tool(ReadOverviewTool::class)->assertSee(__('agents.overview.next')),
        );
    }
}
