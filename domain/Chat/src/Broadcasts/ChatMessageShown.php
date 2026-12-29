<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\ChatMessageEntryData;
use Domain\Chat\Data\MissedReplyData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast of a message an agent wrote or changed in a chat, with its entry as this user sees it, so an open page
 * asks for nothing; one too big to send is left out, and the page reads the newest entries.
 */
final readonly class ChatMessageShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * @param  string  $viewerId
     * @param  string  $inboxId
     * @param  ChatMessageEntryData  $entry
     * @param  Option<MissedReplyData>  $missedReply  its line among the replies the user missed; none for one that is none
     */
    public function __construct(
        public string $viewerId,
        public string $inboxId,
        public ChatMessageEntryData $entry,
        public Option $missedReply = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->viewerId);
    }

    /**
     * The event name the conversation listens for.
     */
    public function broadcastAs(): string
    {
        return 'ChatMessageShown';
    }

    /**
     * The chat, the entry and the missed reply; the chat alone when they are too big to send.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $shown = [
            'inboxId' => $this->inboxId,
            'entry' => $this->entry->toArray(),
            'missedReply' => $this->missedReply
                ->map(static fn (MissedReplyData $reply): array => $reply->toArray())
                ->getOrElse(null),
        ];

        if (strlen((string) json_encode($shown)) > ChatStepShown::ENTRY_BYTES_LIMIT) {
            return ['inboxId' => $this->inboxId];
        }

        return $shown;
    }
}
