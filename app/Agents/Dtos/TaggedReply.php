<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Agents\Exceptions\ReplyTagMissing;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * Closing words that open with [reply:INBOX_ID:MESSAGE_NUMBER]: the agent's reply to that message of that inbox,
 * the tag left out of what is sent.
 */
final class TaggedReply extends Dto
{
    private const string TAG = '/^\[reply:(?<inbox>[^:\]\s]+):(?<number>[1-9]\d*)\]\s*(?<body>\S.*)$/s';

    private function __construct(
        #[Ulid]
        public readonly string $inboxId,
        public readonly int $messageNumber,
        public readonly string $body,
    ) {}

    /**
     * Whether the words open with a reply tag and say something after it.
     */
    public static function isWrittenIn(string $words): bool
    {
        $trimmed = trim($words);

        return preg_match(self::TAG, $trimmed) === 1;
    }

    /**
     * Whether the words are a tagged reply to the message of this number in this inbox.
     */
    public static function isWrittenTo(string $words, string $inboxId, int $messageNumber): bool
    {
        if (! self::isWrittenIn($words)) {
            return false;
        }

        $reply = self::readFrom($words);

        return $reply->inboxId === $inboxId && $reply->messageNumber === $messageNumber;
    }

    /**
     * @throws ReplyTagMissing
     */
    public static function readFrom(string $words): self
    {
        $trimmed = trim($words);

        $hasTag = preg_match(self::TAG, $trimmed, $pieces) === 1;

        if (! $hasTag) {
            throw ReplyTagMissing::in($words);
        }

        return new self($pieces['inbox'], (int) $pieces['number'], trim($pieces['body']));
    }
}
