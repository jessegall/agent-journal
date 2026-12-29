<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Data\ChatAgentTextData;

/**
 * Reads what the agent of a chat is writing now.
 */
final readonly class ChatAgentTextReader
{
    public function __construct(private ChatAgentTurnReader $turns, private AgentTextFeed $feed) {}

    /**
     * The text of the turn that runs for the chat, as far as it got; none while no turn runs.
     *
     * @param  string  $inboxId
     * @return Option<ChatAgentTextData>
     */
    public function textIn(string $inboxId): Option
    {
        return $this->turns->runIn($inboxId)
            ->map(static fn (DriverRunContract $working): RunOrigin => $working->origin())
            ->flatMap($this->feed->textOf(...));
    }
}
