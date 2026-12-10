<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\LeaveDepartingChats\LeaveDepartingChatsCommand;
use Domain\Chat\Events\ChatMembersChanged;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A departing actor leaves every chat it is attached to, and the other members and chats stay as they were.
 */
#[TestsCommand(LeaveDepartingChatsCommand::class)]
final class LeaveDepartingChatsTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    public function test_the_actor_leaves_each_of_its_chats_and_the_others_stay(): void
    {
        $chats = $this->journal->owner()->user('Guest')->user('Visitor')->fixtures(ChatFixtureBuilder::class)
            ->pairChatBetween('Owner', 'Guest')
            ->pairChatBetween('Guest', 'Visitor')
            ->pairChatBetween('Owner', 'Visitor');
        $guest = ActorReference::of($this->journal->userCalled('Guest'));
        $owner = $this->journal->actorCalled('Owner');
        $leftId = $chats->pairChatOf('Owner', 'Guest')->id;
        $alsoLeftId = $chats->pairChatOf('Guest', 'Visitor')->id;
        $untouchedId = $chats->pairChatOf('Owner', 'Visitor')->id;

        $this->journal->asOwner(new LeaveDepartingChatsCommand($guest));

        $left = InboxResolver::one($leftId)->resolve();
        $alsoLeft = InboxResolver::one($alsoLeftId)->resolve();
        $untouched = InboxResolver::one($untouchedId)->resolve();
        $this->assertFalse($left->hasActiveMember($guest));
        $this->assertFalse($alsoLeft->hasActiveMember($guest));
        $this->assertTrue($left->hasActiveMember($owner));
        $this->assertTrue($untouched->hasActiveMember($owner));
    }

    public function test_each_left_chat_changes_its_members_and_the_others_do_not(): void
    {
        $chats = $this->journal->owner()->user('Guest')->user('Visitor')->fixtures(ChatFixtureBuilder::class)
            ->pairChatBetween('Owner', 'Guest')
            ->pairChatBetween('Owner', 'Visitor');
        $leftId = $chats->pairChatOf('Owner', 'Guest')->id;
        $untouchedId = $chats->pairChatOf('Owner', 'Visitor')->id;
        Event::fake([ChatMembersChanged::class]);

        $this->journal->asOwner(new LeaveDepartingChatsCommand(ActorReference::of($this->journal->userCalled('Guest'))));

        $names = [];
        Event::assertDispatched(ChatMembersChanged::class, function (ChatMembersChanged $changed) use (&$names): bool {
            $names[] = $changed->eventName();

            return true;
        });
        $this->assertContains(PageData::ChatMembers->eventNameFor($leftId), $names);
        $this->assertNotContains(PageData::ChatMembers->eventNameFor($untouchedId), $names);
    }
}
