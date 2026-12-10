<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Events\ProjectUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Optional;

/**
 * A codebase the journal works in: its name and the folder it lives in on the host. The root of the Projects domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property string $folder
 */
#[Table('projects')]
final class Project extends RootModel
{
    private const int NAME_MAX_LENGTH = 120;

    // ----------[ Constructors ]----------

    /**
     * A new project with the next project number.
     */
    public static function create(Actor $actor, CreateProjectData $data): self
    {
        $label = trim($data->name);
        self::assertValidName($label);

        $project = new self();
        $project->actor_id = $actor->getKey();
        $project->number = self::nextNumber();
        $project->name = $label;
        $project->folder = $data->folder;
        $project->save();
        $project->raise(new ProjectCreated($project->id, $project->number));

        return $project;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the project by the given values and raises its update event.
     */
    public function updateWith(UpdateProjectData $data): void
    {
        if (! $data->name instanceof Optional) {
            $this->name = trim($data->name);
            self::assertValidName($this->name);
        }

        if (! $data->folder instanceof Optional) {
            $this->folder = $data->folder;
        }

        $this->save();
        $this->raise(new ProjectUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new ProjectDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): ProjectResource
    {
        return ProjectResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a name that is empty or too long.
     */
    private static function assertValidName(string $value): void
    {
        if ($value === '' || mb_strlen($value) > self::NAME_MAX_LENGTH) {
            throw ProjectRefused::invalidName($value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The next value of the project sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('projects_number_seq') as number");

        return (int) $next->number;
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the projects by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Keeps the projects whose name holds the words.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('name', '%'.$words.'%');
    }
}
