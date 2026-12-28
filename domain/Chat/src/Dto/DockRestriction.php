<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * The chats a record may be docked in: any chat, only those that hold a mark of it when its card shows only there, or
 * only the chat a command's run worked in.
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
     * A record that may be docked only in the chat; in none when there is no chat.
     *
     * @param  Option<string>  $inboxId
     * @return self
     */
    public static function onlyIn(Option $inboxId): self
    {
        $inboxIds = $inboxId->map(static fn (string $id): array => [$id])->getOrElse([]);

        return new self(true, $inboxIds);
    }

    /**
     * A record that may be docked in every chat.
     */
    public static function unlimited(): self
    {
        return new self(false, []);
    }

    /**
     * Whether the record may be docked in the chat.
     */
    public function allows(string $inboxId): bool
    {
        return ! $this->isLimitedToMarks || in_array($inboxId, $this->markInboxIds, true);
    }
}
