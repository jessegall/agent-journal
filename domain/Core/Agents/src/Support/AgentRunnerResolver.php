<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\DomainRegistry;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentRunner;

/**
 * Finds the place an agent runs other than the journal's containers; none for an agent the containers run.
 */
final readonly class AgentRunnerResolver
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * The place that claims the agent; none when the journal's containers run it.
     *
     * @param  string  $actorId
     * @return Option<AgentRunner>
     */
    public function claimingRunnerOf(string $actorId): Option
    {
        $claiming = array_find(
            $this->domains->extensionsOf(AgentRunner::class),
            static fn (AgentRunner $runner): bool => $runner->claims($actorId),
        );

        return Option::fromValue($claiming);
    }
}
