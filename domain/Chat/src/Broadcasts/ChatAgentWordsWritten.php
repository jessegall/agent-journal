<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\ChatAgentTextData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast to the members of a chat of the next words its agent thinks or answers, which an open page adds to what
 * it shows.
 */
final readonly class ChatAgentWordsWritten implements ShouldBroadcastNow, ShouldRescue
{
    /**
     * @param  list<string>  $userIds
     * @param  string  $inboxId
     * @param  ChatAgentTextData  $words
     */
    public function __construct(public array $userIds, public string $inboxId, public ChatAgentTextData $words) {}

    /**
     * The channel of each member.
     *
     * @return list<PrivateChannel>
     */
    #[Override]
    public function broadcastOn(): array
    {
        return array_map(ViewerChannel::of(...), $this->userIds);
    }

    /**
     * The event name the chat page listens for.
     */
    public function broadcastAs(): string
    {
        return 'ChatAgentWordsWritten';
    }

    /**
     * The chat and the next words.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'inboxId' => $this->inboxId,
            'words' => $this->words->toArray(),
        ];
    }
}
