<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\States\Contracts\AgentLine;
use App\Engine\States\Contracts\AgentLineKeeper;
use Override;

/**
 * A line a state yields for its agent, which also starts an agent that does nothing.
 */
final readonly class WakeLine implements AgentLine
{
    /**
     * @param  string  $source  what the line is about; a newer line of it replaces one not read yet
     * @param  string  $text
     * @param  Option<string>  $inboxId  the chat of the message the line holds
     * @param  Option<int>  $version  the version of that message
     * @param  Option<string>  $writerId  who wrote what the line holds; none for the journal's own words
     */
    public function __construct(
        public string $source,
        public string $text,
        public Option $inboxId = new None(),
        public Option $version = new None(),
        public Option $writerId = new None(),
    ) {}

    /**
     * The line about a record, which a newer line about that record replaces.
     *
     * @param  RecordReference  $record
     * @param  string  $text
     * @param  Option<string>  $writerId  who wrote what the line holds; none for the journal's own words
     * @return self
     */
    public static function about(RecordReference $record, string $text, Option $writerId = new None()): self
    {
        return new self($record->toText(), $text, writerId: $writerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandFor(string $actorId, AgentLineKeeper $keeper): BusMessage
    {
        return $keeper->commandToWake($actorId, $this);
    }
}
