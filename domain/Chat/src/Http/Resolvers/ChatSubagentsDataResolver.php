<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\Some;
use App\Http\Data\PanelItemData;
use App\Http\Data\PanelListData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\PanelListEntry;
use App\Http\Support\PanelListReader;
use Domain\Chat\Data\SubagentPanelItemData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Dto\SubagentStanding;
use Domain\Core\Agents\SubagentProgresses;
use Domain\Core\Agents\SubagentStandings;
use Override;

/**
 * Reads the subagents started in the chat and those they started themselves, in the groups of their status, the newest
 * first.
 *
 * @implements PageResolver<PanelListData>
 */
final readonly class ChatSubagentsDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private AgentsApi $agents,
        private SubagentStandings $standings,
        private SubagentProgresses $progress,
        private DriverRegistry $drivers,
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
     * Where the subagent stands in the list.
     */
    private static function entryOf(SubagentStanding $standing): PanelListEntry
    {
        return new PanelListEntry($standing->agentId, [$standing->digest], new Some($standing->status->group()));
    }

    /**
     * The subagents with these ids as the items of the list, each opening beside the chat. How far one is whose work
     * may go on was read with its standing.
     *
     * @param  list<SubagentStanding>  $standings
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

        foreach ($this->agents->findManyById($agentIds) as $agent) {
            if (array_key_exists($agent->id, $progress)) {
                $items[] = $this->itemOf($agent, $progress[$agent->id]);
            }
        }

        return $items;
    }

    /**
     * The subagent as an item that opens it in the panel.
     */
    private function itemOf(AgentContract $agent, SubagentProgress $progress): PanelItemData
    {
        $address = route('chats.subagents.show', [
            'inbox' => $this->request->recordId(),
            'record' => $agent->id,
        ]);

        $driver = $this->drivers->markOf($agent->driver);

        return SubagentPanelItemData::ofSubagent($agent, $progress, $driver, $address);
    }
}
