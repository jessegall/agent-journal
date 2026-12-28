<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\JournalLinks\Data\Contract\AcceptResponseData;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Domain\JournalLinks\Data\Contract\MemberData;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Mcp\Tools\JoinJournalTool;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\JournalPair;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinJournalTool::class)]
final class JoinJournalToolTest extends EngineTestCase
{
    use JournalPair;

    public function test_an_agent_joins_with_a_link_and_gets_the_inbox_of_the_chat(): void
    {
        $this->actor();

        $code = LinkSecret::make();
        $hostId = (string) Str::ulid();
        $member = new MemberData((string) Str::ulid(), 'Ada');
        $name = new JournalNameData('Ada’s Journal');
        $accepted = AcceptResponseData::ofLink($hostId, $name, [$member], 'Website');

        $this->fixedResponse = Http::response($accepted->toArray());

        $response = JournalServer::tool(JoinJournalTool::class, ['link' => $this->linkOf($code)]);

        $guest = JournalLink::query()->where('role', JournalLinkRole::Guest)->sole();

        $response->assertHasNoErrors()->assertSee($guest->inbox_id->get())->assertDontSee($code);

        $this->assertSame($hostId, $guest->host_link_id->get());
    }

    public function test_a_link_that_is_no_invite_says_so(): void
    {
        $this->actor();

        JournalServer::tool(JoinJournalTool::class, ['link' => $this->linkOf(LinkSecret::make())])
            ->assertHasErrors([__('journal-links.join_refused.not_found')]);

        $this->assertSame(0, JournalLink::query()->count());
    }
}
