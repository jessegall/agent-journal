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
use Domain\JournalLinks\Support\SharedId;

/**
 * A message the other journal says was written or changed there, once all of it was checked.
 */
final class IncomingMessage extends JournalDto
{
    /**
     * @param  string  $sharedId  its id over there
     * @param  string  $writerId  who wrote it, by their id over there
     * @param  string  $body
     * @param  int  $revision
     * @param  Option<string>  $repliesTo  the shared id of the message it answers; none when it answers none
     * @param  bool  $requestsAnswer
     * @param  list<LinkFile>  $files
     */
    private function __construct(
        public readonly string $sharedId,
        public readonly string $writerId,
        public readonly string $body,
        public readonly int $revision,
        public readonly Option $repliesTo,
        public readonly bool $requestsAnswer,
        public readonly array $files,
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
        $files = LinkFile::listOf($change);
        $isWhole = SharedId::isOne($change->message) && SharedId::isOne($change->writer) && self::fits($body, $files);

        if (! $isWhole || ! is_int($change->revision) || $change->revision < 1) {
            return new None();
        }

        $repliesTo = Option::when(SharedId::isOne($change->repliesTo), $change->repliesTo);

        return new Some(new self(
            $change->message,
            $change->writer,
            $body,
            $change->revision,
            $repliesTo,
            $change->requestsAnswer === true,
            $files,
        ));
    }

    /**
     * Whether the words are words a message here can hold; one with files may have none.
     *
     * @param  string  $body
     * @param  list<LinkFile>  $files
     * @return bool
     */
    private static function fits(string $body, array $files): bool
    {
        $isSaid = trim($body) !== '' || $files !== [];

        return $isSaid && mb_strlen($body) <= CreateMessageData::BODY_LENGTH_LIMIT;
    }
}
