<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\JournalLinks\Mcp\Tools\CreateJournalInviteTool;
use Domain\JournalLinks\Models\JournalInvite;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateJournalInviteTool::class)]
final class CreateJournalInviteToolTest extends EngineTestCase
{
    public function test_an_agent_gets_the_link_of_the_invite_it_makes(): void
    {
        config(['app.url' => 'https://journal.example']);

        $actor = $this->actor();

        JournalServer::tool(CreateJournalInviteTool::class, ['label' => 'Website'])
            ->assertHasNoErrors()
            ->assertSee('journal-invites');

        $this->assertSame($actor->actorId(), JournalInvite::query()->sole()->actor_id);
    }

    public function test_a_journal_without_a_public_address_makes_none(): void
    {
        config(['app.url' => 'http://localhost']);

        $this->actor();

        JournalServer::tool(CreateJournalInviteTool::class, ['label' => 'Website'])
            ->assertHasErrors([__('journal-links.invite_refused.no_address')]);
    }
}
