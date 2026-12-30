<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\SentToViewers;
use Domain\Chat\Data\ChatEntryData;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;

/**
 * The broadcast of a step an agent took in a chat, with the line the conversation shows of it, so an open page
 * requests nothing; a line too big to send is left out, and the page reads the newest entries again.
 */
final readonly class ChatStepShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;
    use SentToViewers;

    /**
     * The most bytes the line takes in a broadcast; a broadcast service refuses bigger messages.
     */
    public const int ENTRY_BYTES_LIMIT = 8_000;

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $inboxId
     * @param  ChatEntryData  $entry
     */
    public function __construct(public array $viewerIds, public string $inboxId, public ChatEntryData $entry) {}

    /**
     * The event name the conversation listens for.
     */
    public function broadcastAs(): string
    {
        return 'ChatStepShown';
    }

    /**
     * The chat and the line of the step; a line too big to send is named by its id alone.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $entry = $this->entry->toArray();
        $fits = strlen((string) json_encode($entry)) <= self::ENTRY_BYTES_LIMIT;

        if ($fits) {
            return [
                'inboxId' => $this->inboxId,
                'entry' => $entry,
            ];
        }

        return [
            'inboxId' => $this->inboxId,
            'entryId' => $this->entry->id,
        ];
    }
}
