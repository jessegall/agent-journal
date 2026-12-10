<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentProject;
use App\Projects\Enums\WorkspaceMode;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

/**
 * The projects an agent works in, each in its mode, and the one it starts in, always one of them; an empty set starts
 * in scratch. Equal sets hold the same projects, modes and main, whatever their order.
 */
final class AgentProjectSetData extends Data
{
    /**
     * @param  list<AgentProjectChoiceData>  $projects
     */
    public function __construct(
        #[DataCollectionOf(AgentProjectChoiceData::class)]
        public readonly array $projects,
        public readonly string|null $mainProjectId = null,
    ) {}

    public static function fromAgent(Agent $agent): self
    {
        $records = $agent->projectRecords->values();
        $choices = [...$records->map(self::choiceOfRecord(...))];
        $main = $records->first(fn (AgentProject $record) => $record->is_main);

        return new self($choices, $main?->project_id);
    }

    public function withProject(string $projectId, WorkspaceMode $mode): self
    {
        $others = $this->withoutProject($projectId)->projects;
        $choice = new AgentProjectChoiceData($projectId, $mode);

        return new self([...$others, $choice], $this->mainProjectId ?? $projectId);
    }

    public function withoutProject(string $projectId): self
    {
        $others = array_filter($this->projects, fn (AgentProjectChoiceData $choice) => $choice->projectId !== $projectId);
        $others = array_values($others);
        $main = $this->mainProjectId === $projectId ? ($others[0]->projectId ?? null) : $this->mainProjectId;

        return new self($others, $main);
    }

    public function equals(self $other): bool
    {
        return $this->mainProjectId === $other->mainProjectId && $this->sortedKeys() === $other->sortedKeys();
    }

    /**
     * The choices that are new beside the earlier set, or chosen there in another mode.
     *
     * @return list<AgentProjectChoiceData>
     */
    public function changedFrom(self $before): array
    {
        $changed = array_filter($this->projects, $before->lacks(...));

        return array_values($changed);
    }

    /**
     * The ids of the projects in this set, in its order.
     *
     * @return list<string>
     */
    public function projectIds(): array
    {
        return array_map(fn (AgentProjectChoiceData $choice): string => $choice->projectId, $this->projects);
    }

    /**
     * The choice of the project in this set, if it holds one.
     *
     * @return Option<AgentProjectChoiceData>
     */
    public function choiceOf(string $projectId): Option
    {
        return Option::fromValue(array_find($this->projects, fn (AgentProjectChoiceData $choice) => $choice->projectId === $projectId));
    }

    private static function choiceOfRecord(AgentProject $record): AgentProjectChoiceData
    {
        return $record->asResource()->projectChoice;
    }

    /**
     * Whether this set holds no choice of the project in that mode.
     */
    private function lacks(AgentProjectChoiceData $choice): bool
    {
        return $this->choiceOf($choice->projectId)->filter(fn (AgentProjectChoiceData $held) => $held->mode === $choice->mode)->isEmpty();
    }

    /**
     * @return list<string>
     */
    private function sortedKeys(): array
    {
        $keys = array_map(fn (AgentProjectChoiceData $choice) => $choice->key(), $this->projects);
        sort($keys);

        return $keys;
    }
}
