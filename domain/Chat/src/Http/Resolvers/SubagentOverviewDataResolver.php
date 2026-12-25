<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Bus\Contracts\BusMessage;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Data\SubagentActivityData;
use Domain\Chat\Data\SubagentLogLineData;
use Domain\Chat\Data\SubagentOverviewData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Support\SubagentActivityReader;
use Domain\Chat\Support\SubagentWorkReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\SubagentProgresses;
use Domain\Core\Agents\SubagentToolCalls;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the overview of the subagent open in the panel beside a chat.
 *
 * @implements PageResolver<SubagentOverviewData>
 */
final readonly class SubagentOverviewDataResolver implements PageResolver
{
    /**
     * How many lines of activity the overview shows.
     */
    private const int NEWEST_ACTIVITY = 3;

    public function __construct(
        private ChatSubagentRequest $request,
        private AgentsApi $agents,
        private SubagentToolCalls $calls,
        private SubagentProgresses $progress,
        private SubagentActivityReader $activities,
        private SubagentWorkReader $work,
    ) {}

    /**
     * The event groups that change what a subagent works on.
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
    public function resolve(): SubagentOverviewData
    {
        $agent = $this->request->record();

        $progress = $this->agents->findMany(AgentFilters::all()->only($agent->id), $this->progress)->first()
            ?? throw new NotFoundHttpException();

        $inboxId = (string) $this->request->route('inbox');
        $report = $progress->result->map(SafeMarkdown::htmlOf(...));
        $records = $this->work->recordsOf($inboxId, $agent->actorId);
        $log = $this->work->logOf($inboxId, $agent->actorId);
        $activity = $this->activityBeside($log, $agent->id);

        return SubagentOverviewData::from([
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
     * @param  list<SubagentLogLineData>  $log
     * @param  string  $agentId
     * @return list<SubagentActivityData>
     */
    private function activityBeside(array $log, string $agentId): array
    {
        if ($log !== []) {
            return [];
        }

        $calls = $this->agents->findMany(AgentFilters::all()->only($agentId), $this->calls)->sole();

        return array_slice($this->activities->linesOf($calls), 0, self::NEWEST_ACTIVITY);
    }
}
