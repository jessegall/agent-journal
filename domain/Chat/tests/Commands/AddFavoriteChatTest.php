<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Events\FavoriteChatAdded;
use Domain\Chat\Exceptions\ChatPreferenceRefused;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddFavoriteChatCommand::class)]
final class AddFavoriteChatTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_chat_becomes_a_favorite_of_this_member_alone_and_once(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor, $this->newActor()]);

        $this->recordEvents();

        $this->dispatch(new AddFavoriteChatCommand($chat->id));
        $this->dispatch(new AddFavoriteChatCommand($chat->id));

        $this->assertDatabaseHas('chat_preferences', [
            'inbox_id' => $chat->id,
            'actor_id' => $actor->actorId(),
            'is_favorite' => true,
            'pinned_position' => null,
        ]);
        $this->assertDatabaseCount('chat_preferences', 1);
        $this->assertRaisedTimes(FavoriteChatAdded::class, 1);
    }

    public function test_an_actor_outside_the_chat_is_refused(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $stranger = $this->newActor();

        $this->expectException(ChatPreferenceRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new AddFavoriteChatCommand($chat->id)));
    }

    /**
     * How many members made an inbox a favorite.
     */
    private function favoriteMemberCount(): int
    {
        return DB::table('inbox_members')->where('is_favorite', true)->count();
    }
}
