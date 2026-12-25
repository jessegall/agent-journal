<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ExternalId;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Support\SharedId;

/**
 * What a member of the other journal did with a message, a reaction or that they read it, once all of it was checked.
 */
final class IncomingMark extends JournalDto
{
    /**
     * @param  string  $sharedId
     * @param  string  $memberId  who did it, by their id over there
     * @param  int  $revision  which version of its words they read
     * @param  Option<Reaction>  $reaction  none for a reading mark, and for an emoji this journal does not have
     */
    private function __construct(
        #[ExternalId('another journal')]
        public readonly string $sharedId,
        #[ExternalId('another journal')]
        public readonly string $memberId,
        public readonly int $revision,
        public readonly Option $reaction,
    ) {}

    /**
     * The mark of the change; none when something of it is missing or not what it says it is.
     *
     * @param  ChangeData  $change
     * @return Option<self>
     */
    public static function of(ChangeData $change): Option
    {
        $isWhole = SharedId::isOne($change->message) && SharedId::isOne($change->writer);

        if (! $isWhole || ! is_int($change->revision)) {
            return new None();
        }

        $reaction = Option::when(is_string($change->reaction), $change->reaction)
            ->flatMap(static fn (string $given): Option => Option::fromValue(Reaction::tryFrom($given)));

        return new Some(new self($change->message, $change->writer, $change->revision, $reaction));
    }
}
