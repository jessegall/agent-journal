<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use Domain\Chat\Models\ChatMark;
use Illuminate\Database\Eloquent\Collection;

/**
 * The chats a record may be docked in: any chat, or only those that hold a mark of it when its card shows only there.
 */
final class DockRestriction extends JournalDto
{
    /**
     * @param  bool  $isLimitedToMarks
     * @param  list<string>  $markInboxIds
     */
    public function __construct(
        public readonly bool $isLimitedToMarks,
        public readonly array $markInboxIds,
    ) {}

    /**
     * The chats of a record whose card shows only where it is marked, or in any chat.
     *
     * @param  bool  $isLimitedToMarks
     * @param  Collection<int, ChatMark>  $marks
     * @return self
     */
    public static function ofMarks(bool $isLimitedToMarks, Collection $marks): self
    {
        $markInboxIds = $marks->pluck('inbox_id')->values()->all();

        return new self($isLimitedToMarks, $markInboxIds);
    }

    /**
     * A record that may be docked in every chat.
     */
    public static function unlimited(): self
    {
        return new self(false, []);
    }

    /**
     * The same chats and the one the record was made in.
     */
    public function including(string $inboxId): self
    {
        return new self($this->isLimitedToMarks, [...$this->markInboxIds, $inboxId]);
    }

    /**
     * Whether the record may be docked in the chat.
     */
    public function allows(string $inboxId): bool
    {
        return ! $this->isLimitedToMarks || in_array($inboxId, $this->markInboxIds, true);
    }
}
