<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Attributes\TextColumns;
use App\Engine\Domains\Concerns\HasDrafts;
use App\Engine\Domains\Concerns\KeepsRevisions;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Concerns\TransfersToActor;
use App\Engine\Records\Contracts\Shareable;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Records\SharedPage;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Engine\Texts\MarkdownFileName;
use App\Enums\Icon;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\DownloadableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\DocumentActionsData;
use Domain\Documents\Data\DocumentListItemData;
use Domain\Documents\Data\DocumentReaderData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentDeleted;
use Domain\Documents\Events\DocumentDrafted;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Events\DocumentPublished;
use Domain\Documents\Events\DocumentRestored;
use Domain\Documents\Events\DocumentUpdated;
use Domain\Documents\Exceptions\DocumentRefused;
use Domain\Documents\Models\Concerns\Api\DocumentRelationApi;
use Domain\Documents\Resources\DocumentResource;
use Domain\Tags\Attributes\TakesTags;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * Lasting knowledge about the project, revised and referred to later. The root of the Documents domain.
 *
 * @implements ApiRecordProvider<DocumentResource>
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
 * @property ClearableOption<string> $drafter_id
 * @property int $text_version
 * @property DocumentType $type
 * @property ClearableOption<string> $report_message_id
 * @property-read Collection<int, DocumentRevision> $revisions
 * @property-read int|null $revisions_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> draftedBy(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forOtherDomains()
 * @method static \App\Engine\Domains\ModelQuery<static> forPanelList()
 * @method static \App\Engine\Domains\ModelQuery<static> forType(\Domain\Documents\Enums\DocumentType $type)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> openTo(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> published()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withBodyStart()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withReadText()
 * @method static \App\Engine\Domains\ModelQuery<static> withRevisionCount()
 * @method static \App\Engine\Domains\ModelQuery<static> withStatuses(\Domain\Documents\Enums\DocumentStatus ...$statuses)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutBody()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutText()
 * @method static \App\Engine\Domains\ModelQuery<static> written()
 * @method static \App\Engine\Domains\ModelQuery<static> writtenBy(list<string> $actorIds)
 *
 * @mixin \Eloquent
 */
#[ListedByOwner]
#[Table('documents')]
#[LeadingActionSignal]
#[SequenceNumber('number')]
#[TakesComments(isOnText: true)]
#[ReloadSignal(DocumentEvent::class)]
#[Searchable('title', 'abstract', 'body')]
#[TextColumns('title', 'body', 'abstract')]
#[FoundAs(Icon::Documents, 'documents.search.document')]
#[TakesTags('documents.index', 'documents.title', 'documents.landing.count')]
#[ReadsWholeTable('only when somebody starts a new document', ['documents'])]
#[Mentionable(['document', 'doc'], [
    'number' => ColumnMatch::Number,
    'title' => ColumnMatch::CloseText,
])]
#[WrittenBy]
final class Document extends RootModel implements
    ActionableRecord,
    AddressedRecord,
    ApiRecordProvider,
    DownloadableRecord,
    ListedRecord,
    ReadableRecord,
    SearchableRecord,
    Shareable,
    TransferableRecord,
    WrittenText
{
    use DocumentRelationApi;
    use HasDrafts;

    /**
     * @use KeepsRevisions<DocumentRevision>
     */
    use KeepsRevisions;

    use MatchesNumber;
    use MatchesWords;
    use TransfersToActor;

    protected const string WORDS_COLUMN = 'title';

    /**
     * How many characters of the body its start holds, enough for a few lines once the marks of Markdown are gone.
     */
    private const int BODY_START = 2_000;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => DocumentStatus::Open,
        'text_version' => 1,
        'type' => DocumentType::Document,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'type' => DocumentType::class,
            'abstract' => ClearableOption::class,
            'body' => ClearableOption::class,
            'drafter_id' => ClearableOption::class,
            'report_message_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new document with the next document number.
     */
    public static function create(Actor $actor, DocumentType $type, CreateDocumentData $data): self
    {
        $document = new self();

        $document->setActor($actor);

        $document->fillFromData($data);

        $document->type = $type;

        $document->save();
        $document->createRevision($actor);
        $document->raise(new DocumentCreated($document->id, $document->number, $actor->actorId()));

        return $document;
    }

    /**
     * The empty draft the actor left, or a new one with the next document number; it gets no revision while it is empty.
     */
    public static function draft(Actor $actor): self
    {
        foreach (self::query()->draftedBy($actor)->withoutText()->option() as $left) {
            return $left;
        }

        $document = new self();

        $document->setActor($actor);

        $document->drafter_id = $actor->actorId();

        $document->save();
        $document->refresh();
        $document->raise(new DocumentDrafted($document->id, $document->number));

        return $document;
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the draft, so everybody and every agent finds the document; refused without a title.
     */
    public function publish(): void
    {
        $this->assertTitled();

        $this->drafter_id->clear();

        $this->save();

        $this->raise(new DocumentPublished($this->id, $this->number, $this->actor_id));
    }

    /**
     * Changes the document by the given values and raises its update event; refused when somebody changed the text since
     * the version the changes were written on. A new revision keeps the text it replaces in the history.
     */
    public function updateWith(Actor $actor, UpdateDocumentData $data, bool $isNewRevision = false): void
    {
        $this->assertNewestText($data->textVersion);
        $this->fillFromData($data);
        $this->saveText($actor, $isNewRevision);
        $this->raise(new DocumentUpdated($this->id, $this->number, $actor->actorId()));
    }

    /**
     * Keeps the message that names the document as a report that was handed in.
     */
    public function nameInMessage(MessageHeader $message): void
    {
        $this->report_message_id = $message->id;

        $this->save();
    }

    /**
     * Gives the document the text of the revision again, as a revision of its own, so the text it had stays in the history.
     */
    public function restore(Actor $actor, DocumentRevision $revision): void
    {
        $this->setTextOf($revision);
        $this->saveText($actor, isNewRevision: true);
        $this->raise(new DocumentRestored($this->id, $this->number, $actor->actorId()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new DocumentDeleted($this->id, $this->number, $this->actor_id));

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

    // ----------[ Predicates ]----------

    /**
     * Whether a message names the document as a report that was handed in.
     */
    public function isNamedInMessage(): bool
    {
        return $this->report_message_id->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * How many lines the text has; none without a text.
     */
    public function lineCount(): int
    {
        return $this->body->map(static fn (string $body): int => substr_count($body, "\n") + 1)->getOrElse(0);
    }

    /**
     * The document with the text it had in the revision, without saving it; refused when it has no such revision.
     */
    public function withTextOfRevision(int $number): self
    {
        $missing = DocumentRefused::revisionMissing($this->number, $number);
        $document = clone $this;

        $document->setTextOf($this->findRevision($number)->getOrThrow($missing));

        return $document;
    }

    /**
     * The number of the document, followed by its abstract when it has one.
     */
    public function numberLine(): string
    {
        foreach ($this->abstract as $abstract) {
            return __('documents.list_item.from_document.line', [
                'number' => $this->number,
                'abstract' => $abstract,
            ]);
        }

        return __('documents.list_item.from_document.line_without_abstract', ['number' => $this->number]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of(
            $this,
            'documents.show',
            "#{$this->number} {$this->title}",
        )->withLine($this->status->label());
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
        return MarkdownFileName::of($this->title);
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
    public function awaitsPublishing(): bool
    {
        return $this->isDraft() && $this->type->is(DocumentType::Document);
    }

    /**
     * A published document with its title, abstract and text; a draft and a report are not shared.
     */
    #[Override]
    public function sharedPage(): Option
    {
        if ($this->isDraft() || ! $this->type->is(DocumentType::Document)) {
            return new None();
        }

        return new Some(SharedPage::reader($this->title, $this->abstract, $this->body));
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

    // ----------[ Scopes ]----------

    /**
     * Keeps the documents of the type.
     *
     * @param  Builder<self>  $query
     * @param  DocumentType  $type
     */
    #[Scope]
    protected function forType(Builder $query, DocumentType $type): void
    {
        $query->where('type', $type);
    }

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

    /**
     * Gives the documents with every column another domain reads of them, which leaves their body out.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forOtherDomains(Builder $query): void
    {
        $query->select([
            'id',
            'actor_id',
            'drafter_id',
            'number',
            'title',
            'abstract',
            'status',
            'type',
            'text_version',
            'created_at',
            'updated_at',
        ]);
    }

    /**
     * Adds to each document its body, and marks that it was read.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withReadText(Builder $query): void
    {
        $query->addSelect('body')->selectRaw('true as is_text_read');
    }

    /**
     * Gives the documents without their body, for a list of titles.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutBody(Builder $query): void
    {
        $query->select(['id', 'number', 'title', 'abstract', 'status', 'actor_id', 'drafter_id']);
    }

    /**
     * Gives the documents with only the start of their body, and with none when an abstract says what they are about.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withBodyStart(Builder $query): void
    {
        $query->withoutBody()->selectRaw(<<<'SQL'
            case when nullif(abstract, '') is null then left(body, ?) end as body
            SQL, [self::BODY_START]);
    }

    /**
     * Gives the documents with only what an item of a list shows, the last changed first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forPanelList(Builder $query): void
    {
        $query->select(['id', 'number', 'title', 'abstract', 'updated_at'])->latest('updated_at');
    }
}
