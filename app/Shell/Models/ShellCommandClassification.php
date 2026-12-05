<?php

declare(strict_types=1);

namespace App\Shell\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Models\Project;
use App\Records\Concerns\RaisesEvents;
use App\Records\Contracts\ReadableModel;
use App\Shell\Data\ReaderDefinition;
use App\Shell\Enums\ShellCommandGroup;
use App\Shell\Events\ShellCommandClassified;
use App\Shell\Events\ShellCommandReaderWritten;
use App\Shell\Resources\ShellCommandClassificationResource;
use App\Support\Eloquent\Contracts\EventSource;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectMembership;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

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
 * @property ReaderDefinition|null $reader
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class ShellCommandClassification extends JournalModel implements EventSource, ProjectOwned, ReadableModel
{
    use BoundedReads;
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
     * Puts the program, classified nowhere yet, into the group, in the project, or in none for an agent in scratch.
     */
    public static function create(
        Project|null $project,
        string $program,
        ShellCommandGroup $group,
        ActorReference $classifier,
    ): self {
        $classification = new self();
        $classification->setClassification($project, $program, $group, $classifier);
        $classification->saveAndAssert();
        $classification->raise(new ShellCommandClassified($project?->id, $program, $group, $classifier));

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

    // ----------[ Queries ]----------

    /**
     * The current project's classification of the program, or none.
     */
    public static function findOfProgram(string $program): self|null
    {
        return self::query()->ofProgram($program)->first();
    }

    /**
     * Those of the programs the current project has classified.
     *
     * @param  list<string>  $programs
     * @return list<string>
     */
    public static function resolveClassifiedAmong(array $programs): array
    {
        if ($programs === []) {
            return [];
        }

        $classified = self::query()->ofPrograms($programs)->limit(count($programs))->pluck('program');

        return array_values($classified->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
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
}
