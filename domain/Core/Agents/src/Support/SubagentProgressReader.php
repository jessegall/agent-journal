<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Contracts\NativeSubagentReader;
use Domain\Core\Agents\Dto\SubagentActivity;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentResource;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads how far subagents are and what they did: a native child from the runs of its host, a journal subagent from the
 * inbox of its assignment and its own runs there.
 */
final readonly class SubagentProgressReader
{
    public function __construct(private NativeSubagentReader $nativeSubagents, private DriverRunStore $runs) {}

    /**
     * How far each of the subagents is, by its id; an agent that is no subagent is left out.
     *
     * @param  Collection<int, Agent>  $agents
     * @return array<string, SubagentProgress>
     */
    public function progressOf(Collection $agents): array
    {
        return [...$this->nativeProgressOf($agents), ...$this->journalProgressOf($agents)];
    }

    /**
     * The tools the subagent used and the files it changed.
     */
    public function activityOf(AgentResource $agent): SubagentActivity
    {
        foreach ($agent->nativeKey as $key) {
            return $this->nativeActivityOf($key);
        }

        foreach (AgentAssignment::query()->forChildren([$agent->id])->option() as $assignment) {
            return $this->activityAbout(InboxSubject::of($assignment->inbox_id));
        }

        return new SubagentActivity([], []);
    }

    /**
     * What the native child with the key did.
     */
    private function nativeActivityOf(string $key): SubagentActivity
    {
        $toolCalls = $this->nativeSubagents->toolCallsOf($key);
        $fileChanges = $this->nativeSubagents->fileChangesOf($key);

        return new SubagentActivity($toolCalls, $fileChanges);
    }

    /**
     * What a journal subagent did in its runs about the subject.
     */
    private function activityAbout(string $subject): SubagentActivity
    {
        $toolCalls = $this->runs->toolCallsOfTypes($subject, ToolType::cases());
        $fileChanges = $this->runs->fileChangesOf($subject);

        return new SubagentActivity($toolCalls, $fileChanges);
    }

    /**
     * How far the native children among the agents are.
     *
     * @param  Collection<int, Agent>  $agents
     * @return array<string, SubagentProgress>
     */
    private function nativeProgressOf(Collection $agents): array
    {
        $children = $agents->load('nativeOccurrence')->whereNotNull('nativeOccurrence');
        $keys = $children->map(self::nativeKeyOf(...))->values()->all();
        $reports = $this->nativeSubagents->reportsOf($keys);
        $progress = [];

        foreach ($children as $child) {
            $report = $reports[self::nativeKeyOf($child)];

            $progress[$child->id] = SubagentProgress::ofNative($child->nativeOccurrence, $report);
        }

        return $progress;
    }

    /**
     * How far the journal subagents among the agents are.
     *
     * @param  Collection<int, Agent>  $agents
     * @return array<string, SubagentProgress>
     */
    private function journalProgressOf(Collection $agents): array
    {
        $agentIds = $agents->pluck('id')->values()->all();
        $assignments = AgentAssignment::query()->forChildren($agentIds)->get()->load(['message', 'newestMessage']);

        $workingSubjects = $this->runs->workingSubjectsOf(self::subjectsOf($assignments));
        $workingIds = $this->runs->workingActorIds();
        $progress = [];

        foreach ($assignments as $assignment) {
            // The one who gave the work also works in this inbox, while it reads the answer.
            $isWorking = in_array(InboxSubject::of($assignment->inbox_id), $workingSubjects, true)
                && in_array($assignment->child_actor_id, $workingIds, true);

            $progress[$assignment->child_id] = SubagentProgress::ofJournal($assignment, $isWorking);
        }

        return $progress;
    }

    /**
     * The subject of the turns about each assignment.
     *
     * @param  Collection<int, AgentAssignment>  $assignments
     * @return list<string>
     */
    private static function subjectsOf(Collection $assignments): array
    {
        return array_map(InboxSubject::of(...), $assignments->pluck('inbox_id')->values()->all());
    }

    /**
     * The key the driver reports the native child by.
     */
    private static function nativeKeyOf(Agent $child): string
    {
        return $child->native_key->get();
    }
}
