<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentNotice;

/**
 * Work arrived for an agent, which reads it with its next step.
 */
final readonly class AgentWorkArrived implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  string  $source
     * @param  string  $text
     * @param  Option<string>  $inboxId  the inbox of the message the work is; none for other work
     * @param  Option<int>  $version  the version of that message the text holds; none for other work
     * @param  Option<string>  $writerId  who wrote what the text holds; none for the journal's own words
     * @param  bool  $startsAgent  whether an agent that does nothing is started for it
     */
    public function __construct(
        public string $actorId,
        public string $source,
        public string $text,
        public Option $inboxId = new None(),
        public Option $version = new None(),
        public Option $writerId = new None(),
        public bool $startsAgent = false,
    ) {}

    /**
     * The work a notice hands over.
     */
    public static function ofNotice(AgentNotice $notice, bool $startsAgent = false): self
    {
        return new self(
            $notice->actorId(),
            $notice->source(),
            $notice->text(),
            $notice->messageInboxId(),
            $notice->messageVersion(),
            Option::fromValue(array_first($notice->writerIds())),
            $startsAgent,
        );
    }
}
