<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\WriteShownText;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Inboxes\Contracts\MessageHeader;

/**
 * Writes what an agent showed while it works as its message in the inbox.
 *
 * @extends AgentCommand<MessageHeader>
 */
#[Atomic]
final readonly class WriteShownTextCommand extends AgentCommand
{
    /**
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $text
     * @param  Option<CarbonInterface>  $writtenAt  none for a text that is written right now
     * @param  Option<string>  $key  the key it is sent under, the same each time until it stands in a message
     * @param  bool  $isOfStoppedTurn  whether its turn was stopped, so it stays above what was sent after the stop
     */
    public function __construct(
        public string $actorId,
        public string $inboxId,
        public string $text,
        public Option $writtenAt = new None(),
        public Option $key = new None(),
        public bool $isOfStoppedTurn = false,
    ) {}
}
