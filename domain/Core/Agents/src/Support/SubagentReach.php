<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Projects\PrivatePathRule;
use Domain\Core\Agents\Contracts\SubagentReachRule;

/**
 * Reads whether a subagent may use paths outside its folder: only to read, only where a user allowed it, and never a
 * folder that holds keys or sign-ins.
 */
final readonly class SubagentReach
{
    public function __construct(
        private Journal $journal,
        private MainAgentReader $mainAgents,
        private PrivatePathRule $private,
    ) {}

    /**
     * Whether the subagent may read the paths, each as its shell line wrote it.
     *
     * @param  string  $actorId
     * @param  list<string>  $paths
     * @return bool
     */
    public function letsRead(string $actorId, array $paths): bool
    {
        if (array_any($paths, $this->private->matches(...))) {
            return false;
        }

        $mainActorId = $this->mainAgents->mainActorIdOf($actorId)->getOrElse($actorId);
        $rules = $this->journal->extensions()->implementing(SubagentReachRule::class)->make();

        return array_any(
            $rules,
            static fn (SubagentReachRule $rule): bool => $rule->letsSubagentsReadOutside($mainActorId),
        );
    }
}
