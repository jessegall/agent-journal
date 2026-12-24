<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\JournalLinks\Enums\LinkChangeType;
use Domain\JournalLinks\Models\LinkChange;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * One change of a shared chat, numbered by the journal it happened in. Only the number and the type are checked here:
 * what a type says beside them is checked when it is taken in, so one wrong change never holds up the others.
 */
final class ChangeData extends JournalData
{
    /**
     * @param  int  $number
     * @param  string  $type
     * @param  mixed  $message  the id of the message over there
     * @param  mixed  $revision  which version of its words these are
     * @param  mixed  $writer  who wrote it, reacted to it or read it, by their id over there
     * @param  mixed  $body
     * @param  mixed  $repliesTo  the shared id of the message it answers; empty when it answers none
     * @param  mixed  $requestsAnswer  whether its writer needs an answer
     * @param  mixed  $reaction  the emoji of a reaction; empty for any other change
     * @param  mixed  $files  the files of the message, each with its id over there, its name, size and type
     */
    public function __construct(
        #[Min(1)]
        public readonly int $number,
        #[Max(32)]
        #[MapName('kind')]
        public readonly string $type,
        public readonly mixed $message = '',
        public readonly mixed $revision = 1,
        public readonly mixed $writer = '',
        public readonly mixed $body = '',
        public readonly mixed $repliesTo = '',
        public readonly mixed $requestsAnswer = false,
        public readonly mixed $reaction = '',
        public readonly mixed $files = [],
    ) {}

    /**
     * That a message is gone.
     */
    public static function deleted(int $number, string $messageId): self
    {
        return new self($number, LinkChangeType::Deleted->value, $messageId);
    }

    /**
     * What somebody did with a message: a reaction, or that they read it.
     *
     * @param  LinkChange  $change
     * @param  Option<string>  $sharedId  what both journals call the message; none for one that is gone
     * @return self
     */
    public static function ofMember(LinkChange $change, Option $sharedId): self
    {
        $reaction = $change->reaction->map(static fn (Reaction $given): string => $given->value);

        return new self(
            $change->number,
            $change->type->value,
            $sharedId->getOrElse(''),
            $change->revision,
            $change->actor_id->getOrElse(''),
            reaction: $reaction->getOrElse(''),
        );
    }

    /**
     * That this side left.
     */
    public static function ended(int $number): self
    {
        return new self($number, LinkChangeType::Ended->value);
    }

    /**
     * Whether it is a change of the type.
     */
    public function isOf(LinkChangeType $type): bool
    {
        return $this->type === $type->value;
    }
}
