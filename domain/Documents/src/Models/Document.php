<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\SequentialRecord;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\AddressedRecord;
use App\Http\Pages\Contracts\DownloadableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\DocumentActionsData;
use Domain\Documents\Data\DocumentListItemData;
use Domain\Documents\Data\DocumentReaderData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentDeleted;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Events\DocumentUpdated;
use Domain\Documents\Exceptions\DocumentRefused;
use Domain\Documents\Models\Concerns\Api\DocumentRelationApi;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * Lasting knowledge about the project, revised and referred to later. The root of the Documents domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property ClearableOption<string> $abstract
 * @property ClearableOption<string> $body
 * @property DocumentStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, DocumentRevision> $newestRevisions
 * @property-read int|null $newest_revisions_count
 * @property-read Collection<int, DocumentRevision> $revisions
 * @property-read int|null $revisions_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withRevisionCount()
 * @method static \App\Engine\Domains\ModelQuery<static> withStatuses(\Domain\Documents\Enums\DocumentStatus $statuses)
 *
 * @mixin \Eloquent
 */
#[Table('documents')]
#[SequenceNumber('number')]
#[ReloadSignal(DocumentEvent::class)]
final class Document extends RootModel implements ActionableRecord, AddressedRecord, DownloadableRecord, ListedRecord, ReadableRecord, SearchableRecord, SequentialRecord
{
    use BelongsToOneActor;
    use DocumentRelationApi;
    use MatchesNumber;
    use MatchesWords;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'title';

    /**
     * The most revisions the history of the reader lists.
     */
    private const int HISTORY_LINE_MAXIMUM = 50;

    /**
     * The columns that hold a document's text; a save that changes one makes a revision.
     */
    private const array TEXT_COLUMNS = ['title', 'abstract', 'body'];

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => DocumentStatus::Open];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'abstract' => ClearableOption::class,
            'body' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new document with the next document number.
     */
    public static function create(Actor $actor, CreateDocumentData $data): self
    {
        $document = new self();

        $document->setActor($actor);
        $document->fillFromData($data);

        $document->save();
        $document->createRevision($actor);
        $document->raise(new DocumentCreated($document->id, $document->number));

        return $document;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the document by the given values and raises its update event.
     */
    public function updateWith(Actor $actor, UpdateDocumentData $data): void
    {
        $this->fillFromData($data, fn (mixed $value) => $this->status->assertGiven($value, $this->endedRefusalOf(...)));

        $isTextChanged = $this->isDirty(self::TEXT_COLUMNS);

        $this->save();

        if ($isTextChanged) {
            $this->createRevision($actor);
        }

        $this->raise(new DocumentUpdated($this->id, $this->number));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new DocumentDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * The document's saved texts.
     *
     * @return HasMany<DocumentRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(DocumentRevision::class);
    }

    /**
     * The revision of the document with the number.
     *
     * @param  int  $number
     * @return HasMany<DocumentRevision, $this>
     */
    public function numberedRevisions(int $number): HasMany
    {
        return $this->revisions()->withNumber($number);
    }

    /**
     * The newest revisions of the document, the newest first, with only what its history line shows.
     *
     * @return HasMany<DocumentRevision, $this>
     */
    public function newestRevisions(): HasMany
    {
        return $this->revisions()->newestNumberFirst()->select([
            'id',
            'document_id',
            'number',
            'created_at',
        ])->limit(self::HISTORY_LINE_MAXIMUM);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function searchedAttributes(): array
    {
        return ['title', 'abstract', 'body'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'documents.show', "#{$this->number} {$this->title}")->withLine($this->status->value);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('documents.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('documents.addressed_record.open_label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function downloadName(): string
    {
        $slug = Str::slug($this->title);

        return "{$slug}.md";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function downloadBody(): Option
    {
        return $this->body;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DocumentResource
    {
        return DocumentResource::from($this);
    }

    /**
     * The document with its status, its abstract and its body.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return DocumentReaderData::from($this);
    }

    /**
     * A document as an item of the documents list, with its number, title and status.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return DocumentListItemData::from($this);
    }

    /**
     * The document's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return DocumentActionsData::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The model's refusal of a move to the status after it ended.
     */
    private function endedRefusalOf(DocumentStatus $next): DocumentRefused
    {
        return DocumentRefused::ended($this->number, $next->value);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the documents to those of the statuses.
     *
     * @param  Builder<self>  $query
     * @param  DocumentStatus  ...$statuses
     */
    #[Scope]
    protected function withStatuses(Builder $query, DocumentStatus ...$statuses): void
    {
        $query->whereIn('status', $statuses);
    }

    /**
     * Limits the documents to those with one of the numbers or one of the ids.
     *
     * @param  Builder<self>  $query
     * @param  list<int>  $numbers
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function named(Builder $query, array $numbers, array $ids): void
    {
        $query->where(static fn (Builder $named) => $named->whereIn('number', $numbers)->orWhereIn('id', $ids));
    }

    /**
     * Limits the documents to those one of the actors wrote or changed.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function writtenBy(Builder $query, array $actorIds): void
    {
        $query->whereHas('revisions', static fn (Builder $revisions) => $revisions->forActorIds($actorIds));
    }

    /**
     * Counts each document's revisions into revisions_count.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withRevisionCount(Builder $query): void
    {
        $query->withCount('revisions');
    }
}
