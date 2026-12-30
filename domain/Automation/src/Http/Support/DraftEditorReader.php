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
use Illuminate\Support\Collection;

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
     * The mark of the agent that changed each of the drafts last, by the id of the draft; a draft a user changed last is
     * left out.
     *
     * @param  Collection<int, AutomationDraft>  $drafts
     * @return array<string, DriverMarkData>
     */
    public function marksOf(Collection $drafts): array
    {
        $editorIds = $drafts->flatMap(static fn (AutomationDraft $draft): array => [...$draft->editor_actor_id]);

        if ($editorIds->isEmpty()) {
            return [];
        }

        $agents = $this->agents->findMany(AgentFilters::forActors($editorIds->unique()->values()->all()))
            ->keyBy(static fn (AgentContract $agent): string => $agent->actorId);

        $marks = [];

        foreach ($drafts as $draft) {
            foreach ($draft->editor_actor_id->flatMap(Option::fromArraysValue($agents, ?)) as $agent) {
                $marks[$draft->id] = $this->drivers->markOf($agent->driver);
            }
        }

        return $marks;
    }

    /**
     * Whether the agent the draft was left to works in its chat now.
     */
    public function isWriting(AutomationDraft $draft): bool
    {
        return $draft->agent_actor_id
            ->map(static fn (string $id): DriverRunFilters => DriverRunFilters::byActors($id)->forSubjects($draft->place))
            ->filter(fn (DriverRunFilters $runs): bool => $this->runs->exists($runs->open()))
            ->isDefined();
    }
}
