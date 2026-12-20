<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentRunner;

/**
 * Finds the place an agent runs other than the journal's containers; none for an agent the containers run.
 */
final readonly class AgentRunnerResolver
{
    public function __construct(private Journal $journal) {}

    /**
     * The place that claims the agent; none when the journal's containers run it.
     *
     * @param  string  $actorId
     * @return Option<AgentRunner>
     */
    public function claimingRunnerOf(string $actorId): Option
    {
        $runners = $this->journal->extensions()->implementing(AgentRunner::class)->make();
        $claiming = array_find($runners, static fn (AgentRunner $runner): bool => $runner->claims($actorId));

        return Option::fromValue($claiming);
    }
}
