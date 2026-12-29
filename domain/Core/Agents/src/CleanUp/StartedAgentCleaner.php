<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp;

use App\Engine\Drivers\CleanUp\AgentCleaner;
use App\Engine\Drivers\CleanUp\CleanUpStatus;
use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\CleanUp\Reasons\AtWork;
use Domain\Core\Agents\CleanUp\Reasons\Kept;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WorkProgressReader;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Container\Attributes\Scoped;

/**
 * Cleans up after child agents: checks what holds for every driver, and leaves the rest to the driver.
 */
#[Scoped]
final readonly class StartedAgentCleaner
{
    public function __construct(
        private AgentCleaner $drivers,
        private WorkProgressReader $children,
        private DriverRunStore $runs,
    ) {}

    /**
     * Whether the child agent can be cleaned up when these loose files may be lost.
     *
     * @param  Agent  $agent
     * @param  list<string>  $lostFiles
     * @return CleanUpStatus
     */
    public function statusFor(Agent $agent, array $lostFiles = []): CleanUpStatus
    {
        $reasons = $this->blockers($agent, $this->progressOf($agent));

        return $this->drivers->statusFor($agent->actor_id, $lostFiles)->after($reasons);
    }

    /**
     * Cleans up after the child agent and takes it out of the lists; its chat, tasks and records stay.
     *
     * @param  Agent  $agent
     * @param  list<string>  $lostFiles
     *
     * @throws CleanUpRefused while something keeps it
     */
    public function retire(Agent $agent, array $lostFiles = []): void
    {
        $this->statusFor($agent, $lostFiles)->assertFree();

        $this->drivers->cleanUp($agent->actor_id, $lostFiles);

        $agent->dismiss($this->progressOf($agent));
    }

    /**
     * What keeps a child agent of any driver.
     *
     * @param  Agent  $agent
     * @param  Option<WorkProgress>  $progress
     * @return list<CleanUpReason>
     */
    private function blockers(Agent $agent, Option $progress = new None()): array
    {
        $reasons = [];

        $isDone = $progress->filter(static fn (WorkProgress $found): bool => $found->status->isOver())->isDefined();

        // Its last turn may go on for a while after its report.
        if (! $isDone || $this->runs->exists(DriverRunFilters::byActors($agent->actor_id)->open()->inTurn())) {
            $reasons[] = new AtWork();
        }

        if ($agent->is_kept) {
            $reasons[] = new Kept();
        }

        return $reasons;
    }

    /**
     * How far the child agent is; none for an agent that is no child agent.
     *
     * @param  Agent  $agent
     * @return Option<WorkProgress>
     */
    private function progressOf(Agent $agent): Option
    {
        return Option::fromArraysValue($this->children->progressOf(new Collection([$agent])), $agent->id);
    }
}
