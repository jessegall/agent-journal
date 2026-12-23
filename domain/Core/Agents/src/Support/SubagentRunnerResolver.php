<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\SubagentRunner;

/**
 * Finds where the subagents of an agent run when that is not in the journal's containers.
 */
final readonly class SubagentRunnerResolver
{
    public function __construct(private Journal $journal) {}

    /**
     * The runner that claims the subagents of the agent; none when they run in the journal's containers.
     *
     * @param  string  $parentActorId
     * @return Option<SubagentRunner>
     */
    public function runnerForSubagentsOf(string $parentActorId): Option
    {
        $runners = $this->journal->extensions()->implementing(SubagentRunner::class)->make();

        $claiming = array_find(
            $runners,
            static fn (SubagentRunner $runner): bool => $runner->claimsSubagentsOf($parentActorId),
        );

        return Option::fromValue($claiming);
    }
}
