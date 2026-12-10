<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ShowsAsListItem;
use App\Http\Pages\Contracts\ShowsAsRecordReader;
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
final class Project extends RootModel implements ShowsAsListItem, ShowsAsRecordReader
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'name';

    private const int NAME_MAX_LENGTH = 120;

    private const string READER_FOLDER = 'Folder';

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
        $project->number = NumberAllocator::of(self::class)->next();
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

    /**
     * The project with its folder.
     */
    public function toRecordReader(): RecordReaderData
    {
        return RecordReaderData::titled("Project {$this->number}")
            ->withSubtitle($this->name)
            ->withField(self::READER_FOLDER, $this->folder);
    }

    /**
     * The project as an item of the projects list.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('projects.show', $this->id);
        $label = "#{$this->number} {$this->name}";

        return ListPageItemData::of($this->id, $label, Icon::Project, $href);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a name that is empty or too long.
     */
    private static function assertValidName(string $value): void
    {
        RequiredText::assertFits($value, self::NAME_MAX_LENGTH, ProjectRefused::invalidName(...));
    }

    // ----------[ Internals ]----------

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
}
