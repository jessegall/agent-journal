<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\StartedConversationData;
use LogicException;

/**
 * What a start gives back: the agent, and what was opened for it. It never says that its program runs already.
 */
final class StartedAgent extends JournalDto
{
    /**
     * @param  AgentContract  $agent
     * @param  bool  $mayRunTurn  whether the one that asked runs a turn of the agent on the server now
     * @param  Option<StartedConversationData>  $opened  none for an agent that was there already
     * @param  Option<string>  $runId  the run its program reports to; none while it has none
     */
    public function __construct(
        public readonly AgentContract $agent,
        public readonly bool $mayRunTurn = false,
        public readonly Option $opened = new None(),
        public readonly Option $runId = new None(),
    ) {}

    /**
     * The conversation that was opened; only a start of a new agent has one.
     */
    public function conversation(): StartedConversationData
    {
        return $this->opened->getOrThrow(new LogicException('This start opened no conversation.'));
    }

    /**
     * The same start with the run the program of the agent reports to.
     */
    public function withRun(string $runId): self
    {
        $opened = $this->opened->map(
            static fn (StartedConversationData $opened): StartedConversationData => $opened->withRun($runId),
        );

        return clone ($this, [
            'opened' => $opened,
            'runId' => new Some($runId),
        ]);
    }

    /**
     * The same start, whose caller runs a turn of the agent now.
     */
    public function withTurn(): self
    {
        return clone ($this, ['mayRunTurn' => true]);
    }
}
