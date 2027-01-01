<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\Some;
use App\Http\Data\PanelItemData;
use App\Http\Data\PanelListData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\PanelListEntry;
use App\Http\Support\PanelListReader;
use Domain\Chat\Entries\StartedAgentRowWriter;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\WorkProgresses;
use Domain\Core\Agents\Contracts\WorkStandings;
use Domain\Core\Agents\Dto\WorkStanding;
use Override;

/**
 * Reads the child agents started in the chat and those they started themselves, in the groups of their status, the
 * newest first.
 *
 * @implements PageResolver<PanelListData>
 */
final readonly class StartedAgentsDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private AgentsApi $agents,
        private WorkStandings $standings,
        private WorkProgresses $progress,
        private StartedAgentRowWriter $rows,
        private PanelListReader $lists,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): PanelListData
    {
        $filters = AgentFilters::startedUnder($this->request->runSubject())->undismissed();
        $standings = $this->agents->findMany($filters, $this->standings)->values()->all();

        return $this->lists->listOf(array_map(self::entryOf(...), $standings), $this->itemsOf($standings, ?));
    }

    /**
     * Where the child agent stands in the list.
     */
    private static function entryOf(WorkStanding $standing): PanelListEntry
    {
        return new PanelListEntry($standing->agentId, [$standing->digest], new Some($standing->status->group()));
    }

    /**
     * The child agents with these ids as the items of the list, each opening beside the chat. How far one is whose work
     * may go on was read with its standing.
     *
     * @param  list<WorkStanding>  $standings
     * @param  list<string>  $agentIds
     * @return list<PanelItemData>
     */
    private function itemsOf(array $standings, array $agentIds): array
    {
        $progress = [];

        foreach ($standings as $standing) {
            foreach ($standing->progress as $known) {
                $progress[$standing->agentId] = $known;
            }
        }

        $unread = array_values(array_diff($agentIds, array_keys($progress)));
        $settled = $this->agents->findMany(AgentFilters::all()->only($unread), $this->progress);
        $progress = [...$progress, ...$settled];
        $items = [];

        $agents = $this->agents->findManyById($agentIds);
        $drivers = $this->rows->lastRunDriversOf($agents->pluck('actorId')->values()->all());

        foreach ($agents as $agent) {
            if (array_key_exists($agent->id, $progress)) {
                $items[] = $this->rows->rowOf($agent, $progress[$agent->id], $this->request->recordId(), $drivers);
            }
        }

        return $items;
    }
}
