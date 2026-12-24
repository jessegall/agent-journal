<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\JournalData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Models\LinkChange;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * One change of a shared chat, numbered by the journal it happened in. Only the number and the kind are checked here:
 * what a kind says beside them is checked when it is taken in, so one wrong change never holds up the others.
 */
final class ChangeData extends JournalData
{
    /**
     * @param  int  $number
     * @param  string  $kind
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
        public readonly string $kind,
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
        return new self($number, LinkChangeKind::Deleted->value, $messageId);
    }

    /**
     * What somebody did with a message: a reaction, or that they read it.
     */
    public static function ofMember(LinkChange $change, string $sharedId): self
    {
        return new self(
            $change->number,
            $change->kind->value,
            $sharedId,
            $change->revision,
            $change->actor_id->getOrElse(''),
            reaction: $change->reaction->map(static fn (Reaction $given): string => $given->value)->getOrElse(''),
        );
    }

    /**
     * That this side left.
     */
    public static function ended(int $number): self
    {
        return new self($number, LinkChangeKind::Ended->value);
    }

    /**
     * Whether it is a change of the kind.
     */
    public function isOf(LinkChangeKind $kind): bool
    {
        return $this->kind === $kind->value;
    }
}
