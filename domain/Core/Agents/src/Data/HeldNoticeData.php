<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * A notice that waits for an agent's next turn or tool: its text, and for one about a message where that stands.
 */
final class HeldNoticeData extends JournalData
{
    /**
     * @param  string  $text
     * @param  Option<string>  $inboxId  the inbox of the message it is about; none for other work
     * @param  Option<int>  $version  the version of that message the text holds; none for other work
     * @param  bool  $needsOwnTurn  whether it waits for a turn of its own, as someone of another journal is in that chat
     * @param  Option<string>  $heldId  the name of this time it was held, so the same words held again are given again
     * @param  bool  $startsAgent  whether the agent is started for it, and again each minute while that does not happen
     * @param  Option<string>  $writerId  who wrote what it holds; none for the journal's own words
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $inboxId = new None(),
        public readonly Option $version = new None(),
        public readonly bool $needsOwnTurn = false,
        public readonly Option $heldId = new None(),
        public readonly bool $startsAgent = false,
        public readonly Option $writerId = new None(),
    ) {}

    /**
     * The notice as it is held from now on, under a name of its own.
     */
    public function heldNow(): self
    {
        return clone ($this, ['heldId' => new Some(strtolower((string) Str::ulid()))]);
    }

    /**
     * Whether it is about a message in the inbox.
     */
    public function isIn(string $inboxId): bool
    {
        return $this->inboxId->select($inboxId)->isDefined();
    }
}
