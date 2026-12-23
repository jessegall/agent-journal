<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\JournalLinks\Mcp\Tools\IndexJournalInvitesTool;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(IndexJournalInvitesTool::class)]
final class IndexJournalInvitesToolTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_it_lists_the_own_invites_that_still_work_without_their_code(): void
    {
        $code = LinkSecret::make();
        $other = $this->invite($this->newActor());
        $actor = $this->actor();
        $open = $this->invite($actor, $code);
        $closed = $this->invite($actor);

        $this->seedAsCommand($closed->withdraw(...));

        JournalServer::tool(IndexJournalInvitesTool::class, [])
            ->assertHasNoErrors()
            ->assertSee($open->id)
            ->assertDontSee([$closed->id, $other->id, $code, LinkSecret::digestOf($code)]);

        JournalServer::tool(IndexJournalInvitesTool::class, ['filter' => 'all'])->assertSee([$open->id, $closed->id]);
    }
}
