<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Mcp\Tools\JoinJournalTool;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\JournalPair;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinJournalTool::class)]
final class JoinJournalToolTest extends EngineTestCase
{
    use JournalPair;
    use SeedsJournalLinks;

    public function test_an_agent_joins_with_a_link_and_gets_the_inbox_of_the_chat(): void
    {
        $this->actor();

        $code = LinkSecret::make();

        $this->invite($this->newActor(), $code);

        $response = JournalServer::tool(JoinJournalTool::class, ['link' => $this->linkOf($code)]);

        $guest = JournalLink::query()->where('role', JournalLinkRole::Guest)->sole();

        $response->assertHasNoErrors()->assertSee($guest->inbox_id->get())->assertDontSee($code);
    }

    public function test_a_link_that_is_no_invite_says_so(): void
    {
        $this->actor();

        JournalServer::tool(JoinJournalTool::class, ['link' => $this->linkOf(LinkSecret::make())])
            ->assertHasErrors([__('journal-links.join_refused.not_found')]);

        $this->assertSame(0, JournalLink::query()->count());
    }
}
