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
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Illuminate\Database\Eloquent\Collection;

/**
 * Cleans up after subagents: checks what holds for every driver, and leaves the rest to the driver.
 */
final readonly class SubagentCleaner
{
    public function __construct(
        private AgentCleaner $drivers,
        private SubagentProgressReader $subagents,
        private DriverRunStore $runs,
    ) {}

    /**
     * Whether the subagent can be cleaned up when these loose files may be lost.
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
     * Cleans up after the subagent and takes it out of the lists; its chat, tasks and records stay.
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
     * What keeps a subagent of any driver.
     *
     * @param  Agent  $agent
     * @param  Option<SubagentProgress>  $progress
     * @return list<CleanUpReason>
     */
    private function blockers(Agent $agent, Option $progress = new None()): array
    {
        $reasons = [];

        $isDone = $progress->filter(static fn (SubagentProgress $found): bool => $found->status->isOver())->isDefined();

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
     * How far the subagent is; none for an agent that is no subagent.
     *
     * @param  Agent  $agent
     * @return Option<SubagentProgress>
     */
    private function progressOf(Agent $agent): Option
    {
        return Option::fromArraysValue($this->subagents->progressOf(new Collection([$agent])), $agent->id);
    }
}
