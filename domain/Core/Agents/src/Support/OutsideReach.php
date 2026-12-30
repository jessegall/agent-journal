<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Projects\PrivatePathRule;
use Domain\Core\Agents\Contracts\OutsideReachRule;

/**
 * Reads whether a child agent may use paths outside its folder: only to read, only where a user allowed it, and never a
 * folder that holds keys or sign-ins.
 */
final readonly class OutsideReach
{
    public function __construct(
        private Journal $journal,
        private MainAgentReader $mainAgents,
        private PrivatePathRule $private,
    ) {}

    /**
     * Whether the child agent may read the paths, each as its shell line wrote it.
     *
     * @param  string  $actorId
     * @param  list<string>  $paths
     * @return bool
     */
    public function letsRead(string $actorId, array $paths): bool
    {
        return ! array_any($paths, $this->private->matches(...)) && $this->letsReadAll($actorId);
    }

    /**
     * Whether the child agent may read everything outside its folder that is not private: yes, unless a rule keeps it in.
     */
    public function letsReadAll(string $actorId): bool
    {
        $mainActorId = $this->mainAgents->mainActorIdOf($actorId)->getOrElse($actorId);
        $rules = $this->journal->extensions()->implementing(OutsideReachRule::class)->make();

        return array_all($rules, static fn (OutsideReachRule $rule): bool => $rule->letsReadOutside($mainActorId));
    }
}
