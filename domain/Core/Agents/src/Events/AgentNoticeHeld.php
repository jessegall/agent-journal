<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Work waits for an agent that runs in a place of its own, to be sent to its driver at its next hook.
 */
final readonly class AgentNoticeHeld implements AgentNoticeEvent
{
    /**
     * @param  string  $actorId
     * @param  string  $source
     * @param  string  $text
     * @param  bool  $startsAgent  whether the agent is to be started for it
     * @param  Option<string>  $inboxId  the inbox of the message the notice is about; none for other work
     * @param  Option<int>  $version  the version of that message the text holds; none for other work
     * @param  Option<string>  $writerId  who wrote what the text holds; none for the journal's own words
     */
    public function __construct(
        public string $actorId,
        public string $source,
        public string $text,
        public bool $startsAgent = false,
        public Option $inboxId = new None(),
        public Option $version = new None(),
        public Option $writerId = new None(),
    ) {}
}
