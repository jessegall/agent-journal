<?php

declare(strict_types=1);

namespace Domain\Notes\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Concerns\TransfersToActor;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Support\SafeMarkdown;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Notes\Data\CreateNoteData;
use Domain\Notes\Data\NoteActionsData;
use Domain\Notes\Data\NoteListItemData;
use Domain\Notes\Data\NoteReaderData;
use Domain\Notes\Data\UpdateNoteData;
use Domain\Notes\Events\NoteCreated;
use Domain\Notes\Events\NoteDeleted;
use Domain\Notes\Events\NoteEvent;
use Domain\Notes\Events\NoteMoved;
use Domain\Notes\Events\NoteUpdated;
use Domain\Notes\Resources\NoteResource;
use Domain\Notes\Support\NoteProjectReader;
use Domain\Tags\Attributes\TakesTags;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A fact kept with a project, which its user and every agent there can find. The root of the Notes domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property ClearableOption<string> $changed_by_actor_id
 * @property int $number
 * @property ClearableOption<string> $project_id
 * @property string $title
 * @property string $text
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> byTitle()
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> lastChangedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withProject()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutProject()
 *
 * @mixin \Eloquent
 */
#[ListedByOwner]
#[Table('notes')]
#[LeadingActionSignal]
#[SequenceNumber('number')]
#[Searchable('title', 'text')]
#[ReloadSignal(NoteEvent::class)]
#[FoundAs(Icon::Note, 'notes.search.note')]
#[TakesTags('notes.index', 'notes.title', 'notes.landing.count')]
#[Mentionable(['note'], [
    'number' => ColumnMatch::Number,
    'title' => ColumnMatch::CloseText,
])]
#[WrittenBy]
final class Note extends RootModel implements
    ActionableRecord,
    AddressedRecord,
    ListedRecord,
    ReadableRecord,
    SearchableRecord,
    TransferableRecord
{
    use MatchesNumber;
    use MatchesWords;
    use TransfersToActor;

    /**
     * The most characters a title holds.
     */
    public const int TITLE_LIMIT = 200;

    /**
     * The most characters a text holds; anything longer is a document.
     */
    public const int TEXT_LIMIT = 5000;

    protected const string WORDS_COLUMN = 'title';

    /**
     * How many characters of a note its first line shows.
     */
    private const int LINE_LENGTH = 160;

    /**
     * The name of the project the note is kept with, once it was read; none for a note without one.
     *
     * @var Option<string>
     */
    private Option $projectName;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'changed_by_actor_id' => ClearableOption::class,
            'project_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new note with the next note number, of the project or outside every one.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $projectId
     * @param  CreateNoteData  $data
     * @return self
     */
    public static function create(Actor $actor, Option $projectId, CreateNoteData $data): self
    {
        $note = new self();

        $note->setActor($actor);
        $note->fillFromData($data);

        $note->putIn($projectId);

        $note->save();

        $note->raise(new NoteCreated($note->id, $note->number));

        return $note;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the note by the given values and raises its update event.
     *
     * @param  Actor  $actor  who changes it
     * @param  Option<string>  $projectId  the project it goes to; none to leave it where it is
     * @param  UpdateNoteData  $data
     */
    public function updateWith(Actor $actor, Option $projectId, UpdateNoteData $data): void
    {
        $this->fillFromData($data);

        $this->changed_by_actor_id = $actor->actorId();

        foreach ($projectId as $id) {
            $this->putIn(new Some($id));
        }

        $this->save();

        $this->raise(new NoteUpdated($this->id, $this->number));
    }

    /**
     * Keeps the note with the project from now on, or without one.
     *
     * @param  Option<string>  $projectId
     */
    public function moveTo(Option $projectId = new None()): void
    {
        $this->putIn($projectId);

        $this->save();

        $this->raise(new NoteMoved($this->id, $this->number));
    }

    /**
     * Supplies the name of the project from a read for many notes.
     *
     * @param  Option<string>  $name
     */
    public function withProjectName(Option $name = new None()): void
    {
        $this->projectName = $name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new NoteDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    /**
     * The start of what the note says, as one plain line.
     */
    public function firstLine(): string
    {
        $firstLine = strtok($this->text, "\n");

        return Str::limit(SafeMarkdown::plainTextOf((string) $firstLine), self::LINE_LENGTH);
    }

    /**
     * The name of the project the note is kept with, or that it has none.
     */
    public function projectName(): string
    {
        return $this->findProjectName()->getOrElse(__('notes.project.none'));
    }

    /**
     * The name of the project the note is kept with; none for a note without one.
     *
     * @return Option<string>
     */
    public function findProjectName(): Option
    {
        if (! isset($this->projectName)) {
            $projects = Container::getInstance()->make(NoteProjectReader::class);

            $this->projectName = $this->project_id->flatMap($projects->findName(...));
        }

        return $this->projectName;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'notes.show', "#{$this->number} {$this->title}")->withLine($this->firstLine());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('notes.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('notes.addressed_record.open_label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): NoteResource
    {
        return NoteResource::from($this);
    }

    /**
     * The note with its text, and whose it is beside it.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return NoteReaderData::from($this);
    }

    /**
     * The note as an item of the notes list, linking to its page.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return NoteListItemData::from($this);
    }

    /**
     * The note's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return NoteActionsData::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Sets the project of the note; none leaves it without one.
     *
     * @param  Option<string>  $projectId
     */
    private function putIn(Option $projectId = new None()): void
    {
        $this->project_id = $projectId->getOrElse(null);

        unset($this->projectName);
    }

    // ----------[ Scopes ]----------

    /**
     * Puts the notes in the order of their titles.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byTitle(Builder $query): void
    {
        $query->orderByRaw('lower(title)')->orderBy('id');
    }

    /**
     * Puts the note that changed last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastChangedFirst(Builder $query): void
    {
        $query->latest('updated_at')->latest('id');
    }

    /**
     * Keeps the notes of the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * Keeps the notes whose project is gone.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutProject(Builder $query): void
    {
        $query->whereNull('project_id');
    }

    /**
     * Loads the names of the projects of the notes together.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withProject(Builder $query): void
    {
        $projects = Container::getInstance()->make(NoteProjectReader::class);

        $query->afterQuery($projects->load(...));
    }
}
