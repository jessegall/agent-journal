<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Agents\Models\AgentProject;
use App\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Dto;

/**
 * The projects an agent works in, each in its mode, and the one it starts in, always one of them; an empty set starts
 * in scratch. Equal sets hold the same projects, modes and main, whatever their order.
 */
final class AgentProjectSet extends Dto
{
    /**
     * @param  list<AgentProjectChoice>  $projects
     */
    public function __construct(public readonly array $projects, public readonly string|null $mainProjectId) {}

    public static function ofAgent(string $agentId): self
    {
        $records = AgentProject::findOfAgent($agentId);
        $choices = array_map(self::choiceOfRecord(...), $records);
        $main = array_find($records, fn (AgentProject $record) => $record->is_main);

        return new self($choices, $main?->project_id);
    }

    public function with(string $projectId, WorkspaceMode $mode): self
    {
        $others = $this->without($projectId)->projects;
        $choice = new AgentProjectChoice($projectId, $mode);

        return new self([...$others, $choice], $this->mainProjectId ?? $projectId);
    }

    public function without(string $projectId): self
    {
        $others = array_filter($this->projects, fn (AgentProjectChoice $choice) => $choice->projectId !== $projectId);
        $others = array_values($others);
        $main = $this->mainProjectId === $projectId ? ($others[0]->projectId ?? null) : $this->mainProjectId;

        return new self($others, $main);
    }

    public function equals(self $other): bool
    {
        return $this->mainProjectId === $other->mainProjectId && $this->sortedKeys() === $other->sortedKeys();
    }

    private static function choiceOfRecord(AgentProject $record): AgentProjectChoice
    {
        return new AgentProjectChoice($record->project_id, $record->mode);
    }

    /**
     * @return list<string>
     */
    private function sortedKeys(): array
    {
        $keys = array_map(fn (AgentProjectChoice $choice) => $choice->key(), $this->projects);
        sort($keys);

        return $keys;
    }
}
