<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Events\AgentProjectKept;
use App\Agents\Events\AgentProjectLeft;
use App\Agents\Models\Concerns\Api\AgentProjectRelationApi;
use App\Agents\Models\Concerns\HasProjectChoice;
use App\Agents\Resources\AgentProjectResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One project an agent works in, in its mode; one of an agent's projects is its main one, the one it starts in.
 *
 * @property string $id
 * @property string $agent_id
 * @property string $project_id
 * @property WorkspaceMode $mode
 * @property bool $is_main
 * @property CarbonImmutable $created_at
 * @property-read Agent $agent
 * @property-read Project $project
 * @property-read AgentProjectChoiceData $project_choice
 * @property-read ProjectFolder|null $readyFolder
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class AgentProject extends JournalModel
{
    use AgentProjectRelationApi;
    use HasProjectChoice;
    use Linkable;

    public const ?string UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'mode' => WorkspaceMode::class,
            'is_main' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The agent works in the project, in the choice's mode.
     */
    public static function create(string $agentId, AgentProjectChoiceData $choice, bool $isMain): self
    {
        $record = new self();
        $record->agent_id = $agentId;
        $record->project_id = $choice->projectId;
        $record->mode = $choice->mode;
        $record->is_main = $isMain;
        $record->saveAndAssert();

        return $record;
    }

    // ----------[ Mutations ]----------

    /**
     * Works on in the project in the choice's mode, as the main project or not.
     */
    public function keep(AgentProjectChoiceData $choice, bool $isMain): void
    {
        $this->mode = $choice->mode;
        $this->is_main = $isMain;
        $this->saveAndAssert();
        $this->raise(new AgentProjectKept($this->agent_id, $this->project_id));
    }

    /**
     * The agent no longer works in the project.
     */
    public function remove(): void
    {
        $this->deleteAndAssert();
        $this->raise(new AgentProjectLeft($this->agent_id, $this->project_id));
    }

    // ----------[ Getters ]----------

    public function asResource(): AgentProjectResource
    {
        return AgentProjectResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The project's folder while it is ready to work in.
     *
     * @return HasOne<ProjectFolder, $this>
     */
    public function readyFolder(): HasOne
    {
        return $this->hasOne(ProjectFolder::class, 'project_id', 'project_id')->ready();
    }

    /**
     * The workspace the agent works in for this project, in its mode.
     *
     * @throws ProjectFolderRefused when the project's folder is not ready
     */
    public function workspace(): ProjectWorkspace
    {
        $this->assertFolderReady();

        return $this->readyFolder->resolveWorkspace($this->mode);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a project whose folder is not ready to work in.
     *
     * @phpstan-assert !null $this->readyFolder
     *
     * @throws ProjectFolderRefused
     */
    public function assertFolderReady(): void
    {
        if ($this->readyFolder === null) {
            throw ProjectFolderRefused::notReady($this->project_id);
        }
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
    protected function mainFirst(Builder $query): void
    {
        $query->orderByDesc('is_main')->orderBy('created_at')->orderBy('id');
    }

    /**
     * The agent the record belongs to.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }

    /**
     * The project the record belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
