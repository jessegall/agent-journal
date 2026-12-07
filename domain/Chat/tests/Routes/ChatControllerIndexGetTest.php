<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Inboxes\Models\Inbox;
use Domain\Chat\ChatDomain;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The chats index opens the owner's newest chat by its inbox; with no chat at all it opens New chat, and makes no chat
 * of its own.
 */
#[TestsRoute('GET', 'chat.index')]
final class ChatControllerIndexGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_index_opens_the_newest_chat_by_its_inbox(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent')->idleAgent('Agent 3', 'agent');

        $chats = $this->journal->fixtures(ChatFixtureBuilder::class)
            ->pairChatBetween('Owner', 'Agent 2')
            ->pairChatBetween('Owner', 'Agent 3');

        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.index'))
            ->assertRedirect(route('chat.show', ['chat' => $chats->pairChatOf('Owner', 'Agent 3')->id]));
    }

    public function test_with_no_chat_the_index_opens_new_chat_and_makes_none(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');

        $inboxes = Inbox::query()->count();
        $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.index'))
            ->assertRedirect(route('chat.new-chat'));

        $this->assertSame($inboxes, Inbox::query()->count());
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(ChatDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
