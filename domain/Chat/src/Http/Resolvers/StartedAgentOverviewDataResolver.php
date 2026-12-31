<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Bus\Contracts\BusMessage;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\RecordNumberWriter;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Data\StartedAgentActivityData;
use Domain\Chat\Data\StartedAgentLogLineData;
use Domain\Chat\Data\StartedAgentOverviewData;
use Domain\Chat\Http\Requests\StartedAgentRequest;
use Domain\Chat\Support\StartedAgentActivityReader;
use Domain\Chat\Support\StartedAgentWorkReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\WorkToolCalls;
use Override;

/**
 * Reads the overview of the child agent open in the panel beside a chat.
 *
 * @implements PageResolver<StartedAgentOverviewData>
 */
final readonly class StartedAgentOverviewDataResolver implements PageResolver
{
    /**
     * How many lines of activity the overview shows.
     */
    private const int NEWEST_ACTIVITY = 3;

    /**
     * How many of the newest tools those lines are made from, as one line can stand for several.
     */
    private const int NEWEST_CALLS = 15;

    public function __construct(
        private StartedAgentRequest $request,
        private AgentsApi $agents,
        private WorkToolCalls $calls,
        private StartedAgentActivityReader $activities,
        private StartedAgentWorkReader $work,
        private RecordNumberWriter $numbers,
    ) {}

    /**
     * The event groups that change what a child agent works on.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array
    {
        return $this->work->reloadSignals();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): StartedAgentOverviewData
    {
        $agent = $this->request->record();

        $progress = $this->request->progress();

        $inboxId = (string) $this->request->route('inbox');
        $report = $progress->result->map($this->numbers->textOf(...))->map(SafeMarkdown::htmlOf(...));
        $records = $this->work->recordsOf($inboxId, $agent->actorId);
        $log = $this->work->logOf($inboxId, $agent->actorId);
        $activity = $this->activityBeside($log, $agent->id);

        return StartedAgentOverviewData::from([
            'reportHtml' => $report,
            'work' => $progress->work,
            'records' => $records,
            'log' => $log,
            'activity' => $activity,
        ]);
    }

    /**
     * The newest it did; none beside a log, which says it in its own words.
     *
     * @param  list<StartedAgentLogLineData>  $log
     * @param  string  $agentId
     * @return list<StartedAgentActivityData>
     */
    private function activityBeside(array $log, string $agentId): array
    {
        if ($log !== []) {
            return [];
        }

        $newest = $this->calls->newest(self::NEWEST_CALLS);
        $calls = $this->agents->findMany(AgentFilters::all()->only($agentId), $newest)->sole();

        return array_slice($this->activities->linesOf($calls), 0, self::NEWEST_ACTIVITY);
    }
}
