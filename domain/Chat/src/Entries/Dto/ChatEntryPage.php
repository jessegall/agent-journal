<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\Option;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Collection;
use Domain\Core\Inboxes\Resources\MessageResource;

/**
 * One page of a chat: its messages and marks in their order, the entry just before it, and whether there are newer ones.
 */
final class ChatEntryPage extends JournalDto
{
    /**
     * @param  Collection<int, MessageResource|ChatMark>  $records
     * @param  Option<ChronologicalPosition>  $previous  none when the page begins at the start of the chat
     * @param  bool  $hasNewer
     */
    public function __construct(
        public readonly Collection $records,
        public readonly Option $previous,
        public readonly bool $hasNewer,
    ) {}

    /**
     * The messages of the page.
     *
     * @return Collection<int, MessageResource>
     */
    public function messages(): Collection
    {
        return $this->records->whereInstanceOf(Message::class)->values();
    }

    /**
     * The marks of the page.
     *
     * @return Collection<int, ChatMark>
     */
    public function marks(): Collection
    {
        return $this->records->whereInstanceOf(ChatMark::class)->values();
    }
}
