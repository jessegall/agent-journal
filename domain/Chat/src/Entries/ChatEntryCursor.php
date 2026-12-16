<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Domains\ChronologicalPosition;
use Domain\Chat\Enums\ChatEntryDirection;

/**
 * Which page of a chat is requested: the entries older or newer than a position, or around it.
 */
final readonly class ChatEntryCursor
{
    /**
     * What the text of a whole cursor looks like.
     */
    public const string PATTERN = '/^(older|newer|around):'.ChronologicalPosition::PATTERN.'$/';

    /**
     * The separator.
     */
    private const string SEPARATOR = ':';

    private function __construct(
        public ChatEntryDirection $direction,
        public ChronologicalPosition $position,
    ) {}

    /**
     * The cursor its text says.
     */
    public static function fromText(string $text): self
    {
        [$direction, $position] = explode(self::SEPARATOR, $text, 2);

        return new self(ChatEntryDirection::from($direction), ChronologicalPosition::fromText($position));
    }

    /**
     * The text of the cursor to the entries older than the position.
     */
    public static function olderThan(string $position): string
    {
        return ChatEntryDirection::Older->value.self::SEPARATOR.$position;
    }

    /**
     * The text of the cursor to the page the position is on.
     */
    public static function around(ChronologicalPosition $position): string
    {
        return ChatEntryDirection::Around->value.self::SEPARATOR.$position->toText();
    }

    /**
     * The text of the cursor to the entries newer than the position.
     */
    public static function newerThan(string $position): string
    {
        return ChatEntryDirection::Newer->value.self::SEPARATOR.$position;
    }
}
