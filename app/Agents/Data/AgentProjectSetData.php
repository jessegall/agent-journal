<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Models\AgentProject;
use App\Projects\Enums\WorkspaceMode;
use App\Resolvers\Agents\AgentProjectResolver;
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
        public readonly string|null $mainProjectId,
    ) {}

    public static function ofAgent(string $agentId): self
    {
        $records = array_values(AgentProjectResolver::forAgent($agentId)->many()->resolve()->all());
        $choices = array_map(self::choiceOfRecord(...), $records);
        $main = array_find($records, fn (AgentProject $record) => $record->is_main);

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

    private static function choiceOfRecord(AgentProject $record): AgentProjectChoiceData
    {
        $resource = $record->asResource();

        return new AgentProjectChoiceData($resource->projectId, $resource->mode);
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
