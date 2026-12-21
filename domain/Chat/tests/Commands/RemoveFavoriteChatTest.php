<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Commands\RemoveFavoriteChat\RemoveFavoriteChatCommand;
use Domain\Chat\Events\FavoriteChatRemoved;
use Domain\Chat\Exceptions\ChatPreferenceRefused;
use Domain\Chat\Models\ChatPreference;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RemoveFavoriteChatCommand::class)]
final class RemoveFavoriteChatTest extends EngineTestCase
{
    public function test_the_member_takes_the_inbox_off_its_favorites_once(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$actor]);

        $this->dispatch(new AddFavoriteChatCommand($chat->id));

        $this->recordEvents();

        $this->dispatch(new RemoveFavoriteChatCommand($chat->id));
        $this->dispatch(new RemoveFavoriteChatCommand($chat->id));

        $this->assertDatabaseCount('chat_preferences', 0);
        $this->assertRaisedTimes(FavoriteChatRemoved::class, 1);
    }

    public function test_an_actor_outside_the_chat_is_refused(): void
    {
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()]);
        $stranger = $this->newActor();

        $this->expectException(ChatPreferenceRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new RemoveFavoriteChatCommand($chat->id)));
    }

    public function test_removing_a_favorite_keeps_its_pin(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);

        $this->dispatch(new PinChatCommand($chat->id));
        $this->dispatch(new AddFavoriteChatCommand($chat->id));
        $this->dispatch(new RemoveFavoriteChatCommand($chat->id));

        $preferences = ChatPreference::query()->forActor($actor)->inChat($chat->id)->sole();

        $this->assertTrue($preferences->isPinned());
        $this->assertFalse($preferences->is_favorite);
    }

    public function test_leaving_and_deleting_a_chat_remove_its_preferences(): void
    {
        $actor = $this->actor();
        $other = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$actor, $other]);

        $this->dispatch(new AddFavoriteChatCommand($chat->id));
        $this->asActor($other, fn () => $this->dispatch(new PinChatCommand($chat->id)));
        $this->dispatch(new RemoveInboxMemberCommand($chat->id, $actor->actorId()));

        $this->assertDatabaseMissing('chat_preferences', ['inbox_id' => $chat->id, 'actor_id' => $actor->actorId()]);
        $this->assertDatabaseHas('chat_preferences', ['inbox_id' => $chat->id, 'actor_id' => $other->actorId()]);

        $this->asActor($other, fn () => $inboxes->delete($chat->id));

        $this->assertDatabaseCount('chat_preferences', 0);
    }
}
