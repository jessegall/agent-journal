<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Automation\Models\AutomationDraft;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Reads which agent changed a draft last, and whether one writes in it now.
 */
final readonly class DraftEditorReader
{
    public function __construct(
        private AgentsApi $agents,
        private DriverRegistry $drivers,
        private DriverRunStore $runs,
    ) {}

    /**
     * The mark of the agent that changed the draft last; none when a user did.
     *
     * @param  AutomationDraft  $draft
     * @return Option<DriverMarkData>
     */
    public function markOf(AutomationDraft $draft): Option
    {
        return $draft->editor_actor_id
            ->flatMap(fn (string $id): Option => $this->agents->findFirst(AgentFilters::forActors([$id])))
            ->map(fn (AgentContract $agent): DriverMarkData => $this->drivers->markOf($agent->driver));
    }

    /**
     * Whether the agent the draft was left to works in its chat now.
     */
    public function isWriting(AutomationDraft $draft): bool
    {
        return $draft->agent_actor_id
            ->map(static fn (string $id): DriverRunFilters => DriverRunFilters::byActors($id)->forSubjects($draft->place))
            ->filter(fn (DriverRunFilters $runs): bool => $this->runs->exists($runs->unended()))
            ->isDefined();
    }
}
