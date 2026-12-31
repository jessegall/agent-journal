<?php

declare(strict_types=1);

namespace Tests\JournalLinks;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Mcp\Attributes\SafeWithOutsiders;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\JournalLinks\Support\OnlyTalk;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OnlyTalk::class)]
final class ToolsWithOutsidersTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsInbox;
    use SeedsJournalLinks;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = $this->agentActor();
        $this->user = $this->actor();
        $this->link = $this->hostLink($this->user);

        $this->domain(InboxesApi::class)->addMember($this->link->inbox_id->get(), $this->agent->actorId());
    }

    public function test_only_these_tools_are_safe_while_an_agent_only_talks(): void
    {
        $tools = $this->app->make(ToolIndex::class)->namesWith(SafeWithOutsiders::class);

        $this->assertSame([
            'memory_weigh',
            'message_reactions_add',
            'messages_create',
            'messages_index',
            'messages_read',
            'overview_read',
            'skills_read',
            'stops_read',
            'uploads_read',
        ], collect($tools)->sort()->values()->all());
    }
}
