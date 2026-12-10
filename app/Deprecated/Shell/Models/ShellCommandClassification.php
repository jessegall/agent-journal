<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\EventSource;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectMembership;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\Concerns\RaisesEvents;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\Shell\Events\ShellCommandClassified;
use App\Deprecated\Shell\Events\ShellCommandReaderWritten;
use App\Deprecated\Shell\Resources\ShellCommandClassificationResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The group an agent put a program no rule knows into, in one project: once classified, running the program no longer
 * asks its agent to classify it.
 *
 * @property string $id
 * @property string|null $project_id
 * @property string $program
 * @property ShellCommandGroup $group
 * @property string $actor_type
 * @property string $actor_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property ReaderDefinition|null $reader
 * @property-read Project|null $project
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ShellCommandClassification extends JournalModel implements EventSource, ProjectOwned, RootModel
{
    use Linkable;
    use ProjectMembership;
    use RaisesEvents;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group' => ShellCommandGroup::class,
            'reader' => ReaderDefinition::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Puts the program, classified nowhere yet, into the group in the project.
     */
    public static function create(Project $project, string $program, ShellCommandGroup $group, ActorReference $classifier): self
    {
        $classification = new self();
        $classification->classify($project, $program, $group, $classifier);

        return $classification;
    }

    /**
     * Puts the program, classified nowhere yet, into the group for an agent in scratch, which works in no project.
     */
    public static function createForScratch(string $program, ShellCommandGroup $group, ActorReference $classifier): self
    {
        $classification = new self();
        $classification->classify(null, $program, $group, $classifier);

        return $classification;
    }

    // ----------[ Mutations ]----------

    /**
     * The program was classified before and now goes into this group.
     */
    public function moveTo(ShellCommandGroup $group, ActorReference $classifier): void
    {
        $this->group = $group;
        $this->actor_type = $classifier->actorType();
        $this->actor_id = $classifier->actorId();
        $this->saveAndAssert();
        $this->raise(new ShellCommandClassified($this->project_id, $this->program, $group, $classifier));
    }

    /**
     * The program now has the reader that turns its output into a result.
     */
    public function writeReader(ReaderDefinition $reader, ActorReference $writer): void
    {
        $this->reader = $reader;
        $this->saveAndAssert();
        $this->raise(new ShellCommandReaderWritten($this->project_id, $this->program, $writer));
    }

    /**
     * The classification as it is sent out.
     */
    public function asResource(): ShellCommandClassificationResource
    {
        return ShellCommandClassificationResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Internals ]----------

    /**
     * A program classified in scratch belongs to no project, and counts under every selection.
     */
    protected static function showsGlobalRecords(): bool
    {
        return true;
    }

    private function setClassification(
        Project|null $project,
        string $program,
        ShellCommandGroup $group,
        ActorReference $classifier,
    ): void {
        $this->project_id = $project?->id;
        $this->program = $program;
        $this->group = $group;
        $this->actor_type = $classifier->actorType();
        $this->actor_id = $classifier->actorId();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofProgram(Builder $query, string $program): void
    {
        $query->where('program', $program);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $programs
     */
    #[Scope]
    protected function ofPrograms(Builder $query, array $programs): void
    {
        $query->whereIn('program', $programs);
    }

    private function classify(Project|null $project, string $program, ShellCommandGroup $group, ActorReference $classifier): void
    {
        $this->setClassification($project, $program, $group, $classifier);
        $this->saveAndAssert();
        $this->raise(new ShellCommandClassified($project?->id, $program, $group, $classifier));
    }
}
