<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Enums\RequiredAction;

/**
 * One message an agent has to answer, report on or read before anything else.
 */
final class RequiredGoalItem extends JournalDto
{
    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  RequiredAction  $action
     * @param  int  $usedToolUses  the tools counted for it before the direction counted them
     * @param  bool  $isCounted  whether the message came during a turn or waited, so the tools before its answer count
     * @param  Option<string>  $howToRead  the sentence that says how it is read, when the message itself is not all
     * @param  Option<string>  $on  how a short line names the record the message is about
     * @param  bool  $isPaused  whether the work it is about is paused, so nothing is owed for now
     * @param  Option<RecordReference>  $record  the goal the message is the brief of
     */
    public function __construct(
        public readonly string $inboxId,
        public readonly string $messageId,
        public readonly RequiredAction $action,
        public readonly int $usedToolUses = 0,
        public readonly bool $isCounted = true,
        public readonly Option $howToRead = new None(),
        public readonly Option $on = new None(),
        public readonly bool $isPaused = false,
        public readonly Option $record = new None(),
    ) {}

    /**
     * The name of the duty: what is to be done with which message.
     */
    public function key(): string
    {
        return "{$this->inboxId}:{$this->messageId}:{$this->action->value}";
    }

    /**
     * Whether it is about the message.
     */
    public function isAbout(string $inboxId, string $messageId): bool
    {
        return $this->inboxId === $inboxId && $this->messageId === $messageId;
    }

    /**
     * The same duty as one about a record, which may be paused.
     */
    public function covering(CoveredBrief $brief): self
    {
        return clone ($this, [
            'on' => $brief->label,
            'isPaused' => $brief->isPaused,
            'record' => new Some($brief->record),
        ]);
    }

    /**
     * The same duty with another action.
     */
    public function asking(RequiredAction $action): self
    {
        return clone ($this, ['action' => $action]);
    }

    /**
     * The same duty, saying how it is read when the other one says so and this one does not.
     */
    public function readingAs(self $other): self
    {
        if ($this->howToRead->isDefined()) {
            return $this;
        }

        return clone ($this, ['howToRead' => $other->howToRead]);
    }
}
