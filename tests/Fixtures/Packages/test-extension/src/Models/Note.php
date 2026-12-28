<?php

declare(strict_types=1);

namespace Domain\TestExtension\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Events\NoteCreated;
use Domain\TestExtension\Events\NoteEvent;
use Domain\TestExtension\Resources\NoteResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * A note.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $title
 * @property-read int|null $note_count  how many notes have the title, when they are counted
 */
#[Table('test_extension_notes')]
#[ReloadSignal(NoteEvent::class)]
final class Note extends RootModel implements ListedRecord
{
    use BelongsToOneActor;

    /**
     * Creates a note of the actor.
     */
    public static function create(Actor $actor, CreateNoteData $data): self
    {
        $note = new self();

        $note->setActor($actor);
        $note->fillFromData($data);
        $note->save();
        $note->raise(new NoteCreated($note->id));

        return $note;
    }

    #[Override]
    public function asResource(): NoteResource
    {
        return NoteResource::from($this);
    }

    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ListPageItemData::atRoute($this->id, $this->title, Icon::Lines, 'test-notes.index');
    }

    /**
     * Gives each title once, in order, with how many of the notes have it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function countedByTitle(Builder $query): void
    {
        $query->select('title')->selectRaw('count(*) as note_count')->groupBy('title')->orderBy('title');
    }
}
