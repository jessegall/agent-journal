<?php

declare(strict_types=1);

namespace Domain\TestExtension\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Data\NoteListItemData;
use Domain\TestExtension\Events\NoteCreated;
use Domain\TestExtension\Events\TestNoteEvent;
use Domain\TestExtension\Resources\NoteResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A note.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $title
 * @property Carbon|null $created_at
 * @property-read int|null $note_count  how many notes have the title, when they are counted
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 */
#[Table('test_extension_notes')]
#[ReloadSignal(TestNoteEvent::class)]
final class Note extends RootModel implements ListedRecord
{
    use BelongsToOneActor;

    // ----------[ Constructors ]----------

    /**
     * Creates a note of the actor.
     */
    public static function create(Actor $actor, CreateNoteData $data): self
    {
        $note = new self();

        $note->setActor($actor);
        $note->fillFromData($data);
        $note->save();
        $note->raise(new NoteCreated($note->id, $actor->actorId(), str_ends_with($note->title, '?')));

        return $note;
    }

    // ----------[ Getters ]----------

    /**
     * The note's values for other parts of the journal.
     */
    #[Override]
    public function asResource(): NoteResource
    {
        return NoteResource::from($this);
    }

    /**
     * The note as an item of the list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return NoteListItemData::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Orders notes from the most recently created first.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('id');
    }

    /**
     * Orders notes from the first created first.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->oldest('id');
    }

    /**
     * Takes at most so many records, after the first ones it passes over.
     *
     * @param  Builder<self>  $query
     * @param  int  $offset
     * @param  int  $most
     * @return void
     */
    #[Scope]
    protected function slice(Builder $query, int $offset, int $most): void
    {
        $query->offset($offset)->limit($most);
    }

    /**
     * Selects the notes with the title.
     *
     * @param  Builder<self>  $query
     * @param  string  $title
     * @return void
     */
    #[Scope]
    protected function titled(Builder $query, string $title): void
    {
        $query->where('title', $title);
    }

    /**
     * Gives each of the actor's titles once, in order, with how many notes have it.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function titleCountsFor(Builder $query, Actor $actor): void
    {
        $this->forActor($query, $actor);

        $query->select('title')->selectRaw('count(*) as note_count')->groupBy('title')->orderBy('title');
    }

    /**
     * Selects the actor's notes with one of the titles, the oldest first.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     * @param  list<string>  $titles
     */
    #[Scope]
    protected function titledAmong(Builder $query, Actor $actor, array $titles): void
    {
        $this->forActor($query, $actor);

        $query->whereIn('title', $titles)->oldest('id');
    }

    /**
     * Selects notes whose title ends with a question mark.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->whereLike('title', '%?');
    }
}
