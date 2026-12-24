<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use Domain\Chat\Data\NewAgentChoiceData;
use Domain\Core\Agents\Dto\AgentChoice;

/**
 * A choice another domain adds to the start of a chat, about what its new agent works by or starts on.
 */
interface NewAgentChoice
{
    /**
     * The name the choice is sent under.
     */
    public function key(): string;

    /**
     * Where the choice stands among the others, the lowest first; the agent is given what was chosen in the same order.
     */
    public function order(): int;

    /**
     * What there is to choose, and what is chosen at first.
     */
    public function offer(): NewAgentChoiceData;

    /**
     * The driver, model and effort the option brings; none for one that brings none. An option that is gone is refused.
     *
     * @param  string  $value
     * @return Option<AgentChoice>
     */
    public function runsOn(string $value): Option;

    /**
     * Gives the agent of a new chat the chosen option, before it first starts.
     */
    public function giveTo(string $agentActorId, string $value): void;
}
