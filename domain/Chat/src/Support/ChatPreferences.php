<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Chat\Exceptions\ChatPreferenceRefused;
use Domain\Chat\Models\ChatPreference;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads a viewer's custom preferences and their default tab positions.
 */
#[Scoped]
final readonly class ChatPreferences
{
    public function __construct(private ChatInboxReader $inboxes) {}

    /**
     * The viewer's stored preferences, indexed by chat.
     *
     * @param  Actor  $actor
     * @param  list<string>  $inboxIds
     * @return Collection<string, ChatPreference>
     */
    public static function ofChats(Actor $actor, array $inboxIds): Collection
    {
        return ChatPreference::query()->forActor($actor)->inChats($inboxIds)->get()->keyBy('inbox_id')->toBase();
    }

    /**
     * The ids of the viewer's favorite chats.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public static function favoriteIds(Actor $actor): array
    {
        $ids = ChatPreference::query()->forActor($actor)->favorites()->pluck('inbox_id')->all();

        return array_map(strval(...), array_values($ids));
    }

    /**
     * The default position of a member's tab, refused if they no longer belong to the chat.
     */
    public function requireDefaultPosition(InboxContract $chat, Actor $actor): float
    {
        return $this->inboxes->findById($chat->id)
            ->flatMap(self::defaultPositionOf(?, $actor))
            ->getOrThrow(ChatPreferenceRefused::notMember());
    }

    /**
     * The position to use for a chat with no custom order, based on when its member joined.
     *
     * @param  InboxContract  $chat
     * @param  Actor  $actor
     * @return Option<float>
     */
    public static function defaultPositionOf(InboxContract $chat, Actor $actor): Option
    {
        return $chat->joinedAtOf($actor->actorId())->map(self::positionAt(...));
    }

    /**
     * The instant a new tab enters the default order.
     */
    private static function positionAt(Carbon $joinedAt): float
    {
        return (float) $joinedAt->format('U.u');
    }
}
