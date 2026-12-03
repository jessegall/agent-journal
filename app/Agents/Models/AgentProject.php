<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Dtos\AgentProjectChoice;
use App\Agents\Resources\AgentProjectResource;
use App\Projects\Enums\WorkspaceMode;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * One project an agent works in, in its mode; one of an agent's projects is its main one, the one it starts in.
 *
 * @property string $id
 * @property string $agent_id
 * @property string $project_id
 * @property WorkspaceMode $mode
 * @property bool $is_main
 * @property CarbonImmutable $created_at
 *
 * @mixin \Eloquent
 */
final class AgentProject extends JournalModel
{
    public const ?string UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'mode' => WorkspaceMode::class,
            'is_main' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The agent works in the project, in the choice's mode.
     */
    public static function place(string $agentId, AgentProjectChoice $choice, bool $isMain): self
    {
        $row = new self();
        $row->agent_id = $agentId;
        $row->project_id = $choice->projectId;
        $row->mode = $choice->mode;
        $row->is_main = $isMain;
        $row->saveAndAssert();

        return $row;
    }

    // ----------[ Mutations ]----------

    /**
     * Works on in the project in the choice's mode, as the main project or not.
     */
    public function keep(AgentProjectChoice $choice, bool $isMain): void
    {
        $this->mode = $choice->mode;
        $this->is_main = $isMain;
        $this->saveAndAssert();
    }

    /**
     * The agent no longer works in the project.
     */
    public function leave(): void
    {
        $this->delete();
    }

    // ----------[ Queries ]----------

    /**
     * The agent's projects, its main one first, then by when it was given each.
     *
     * @return list<self>
     */
    public static function findOfAgent(string $agentId): array
    {
        return array_values(self::query()->ofAgent($agentId)->mainFirst()->get()->all());
    }

    /**
     * The project the agent starts in, when it works in any.
     */
    public static function findMainOf(string $agentId): self|null
    {
        return self::query()->ofAgent($agentId)->main()->first();
    }

    public function asResource(): AgentProjectResource
    {
        return AgentProjectResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function main(Builder $query): void
    {
        $query->where('is_main', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function mainFirst(Builder $query): void
    {
        $query->orderByDesc('is_main')->orderBy('created_at')->orderBy('id');
    }
}
