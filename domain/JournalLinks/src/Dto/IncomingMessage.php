<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Support\IncomingText;

/**
 * A message the other journal says was written or changed there, once all of it was checked.
 */
final class IncomingMessage extends JournalDto
{
    /**
     * How an id is written.
     */
    private const string ID = '/^[0-9a-z]{26}$/iD';

    /**
     * @param  string  $sharedId  its id over there
     * @param  string  $writerId  who wrote it, by their id over there
     * @param  string  $body
     * @param  int  $revision
     * @param  Option<string>  $repliesTo  the shared id of the message it answers; none when it answers none
     */
    private function __construct(
        public readonly string $sharedId,
        public readonly string $writerId,
        public readonly string $body,
        public readonly int $revision,
        public readonly Option $repliesTo,
    ) {}

    /**
     * The message of the change; none when something of it is missing or not what it says it is.
     *
     * @param  ChangeData  $change
     * @return Option<self>
     */
    public static function of(ChangeData $change): Option
    {
        $body = IncomingText::of($change->body);
        $isWhole = self::isId($change->message) && self::isId($change->writer) && self::fits($body);

        if (! $isWhole || ! is_int($change->revision) || $change->revision < 1) {
            return new None();
        }

        $repliesTo = Option::when(self::isId($change->repliesTo), $change->repliesTo);

        return new Some(new self($change->message, $change->writer, $body, $change->revision, $repliesTo));
    }

    /**
     * Whether the value is written as an id is.
     */
    private static function isId(mixed $given): bool
    {
        return is_string($given) && preg_match(self::ID, $given) === 1;
    }

    /**
     * Whether the words are words a message here can hold.
     */
    private static function fits(string $body): bool
    {
        return trim($body) !== '' && mb_strlen($body) <= CreateMessageData::BODY_LENGTH_LIMIT;
    }
}
