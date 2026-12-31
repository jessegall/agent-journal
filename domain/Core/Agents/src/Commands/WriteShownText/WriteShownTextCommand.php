<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\WriteShownText;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Writes what an agent showed while it works as its message in the inbox, and each block with a reply command where it
 * names.
 *
 * @extends AgentCommand<mixed>
 */
#[Atomic]
final readonly class WriteShownTextCommand extends AgentCommand
{
    /**
     * @param  string  $actorId
     * @param  string  $runId  the run that showed it
     * @param  string  $inboxId
     * @param  string  $text
     * @param  Option<CarbonInterface>  $writtenAt  when the agent began it, where it stands in the inbox; none for now
     * @param  Option<string>  $key  the key it is sent under, the same each time until it stands in a message
     * @param  Option<string>  $writtenForActorId  the agent whose message started the turn the text opens
     * @param  bool  $isNarration  whether the agent wrote it between two tools, to nobody
     */
    public function __construct(
        public string $actorId,
        public string $runId,
        public string $inboxId,
        public string $text,
        public Option $writtenAt = new None(),
        public Option $key = new None(),
        public bool $isNarration = false,
        public Option $writtenForActorId = new None(),
    ) {}
}
