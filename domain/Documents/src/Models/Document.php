<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Actors\ActorReference;
use App\Actors\Concerns\HasCreator;
use App\Actors\Contracts\Actor;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Concerns\FindsChangedRecords;
use App\Models\Support\Concerns\HasNumber;
use App\Models\Support\Contracts\EventSource;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectOrGlobalMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Models\Project;
use App\Records\Contracts\Commentable;
use App\Records\Contracts\Numbered;
use App\Records\Contracts\Shareable;
use App\Records\Models\NumberGroup;
use App\Records\Reads\Contracts\TextContent;
use App\Records\RecordMetadata;
use App\Support\Concerns\OrdersById;
use App\Support\Reads\Exceptions\TextVersionUnavailable;
use App\Support\ShareRecordCard;
use App\Support\Text\Dtos\TextVersion;
use Carbon\CarbonImmutable;
use Domain\Documents\Data\DockSuggestion;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Dtos\RetainedDraftView;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentFirstRevisionSet;
use Domain\Documents\Events\DocumentPublished;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Models\Concerns\Api\DocumentRelationApi;
use Domain\Documents\Models\Concerns\CreatedWithAttention;
use Domain\Documents\Models\Concerns\Settles;
use Domain\Documents\Models\Concerns\SharedWithComments;
use Domain\Documents\Policies\DocumentPolicy;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $number_group_id
 * @property int $number
 * @property string|null $project_id
 * @property string $creator_type
 * @property string $creator_id
 * @property AttentionStatus $attention
 * @property string|null $current_revision_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read PublicationCard $card
 * @property-read Collection<int, DocumentClose> $closes
 * @property-read int|null $closes_count
 * @property-read Collection<int, DocumentClose> $closesLastFirst
 * @property-read int|null $closes_last_first_count
 * @property-read ActorReference $creator
 * @property-read DocumentRevision|null $currentPublishedRevision
 * @property-read DocumentRevision|null $currentRevision
 * @property-read DockSuggestion $dock_card
 * @property-read DocumentDraft|null $draft
 * @property-read RecordSettlement|null $lastSettlement
 * @property-read NumberGroup $numberGroup
 * @property-read Option<DocumentDraft> $open_draft
 * @property-read Project|null $project
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, RetainedDraft> $retainedDrafts
 * @property-read int|null $retained_drafts_count
 * @property-read Collection<int, DocumentRevision> $revisions
 * @property-read int|null $revisions_count
 * @property-read Collection<int, RecordSettlement> $settlements
 * @property-read int|null $settlements_count
 * @property-read DocumentView $view
 *
 * @mixin \Eloquent
 */
#[UsePolicy(DocumentPolicy::class)]
final class Document extends JournalModel implements
    Commentable,
    EventSource,
    Numbered,
    ProjectOwned,
    RootModel,
    Shareable,
    TextContent
{
    use CreatedWithAttention;
    use DocumentRelationApi;
    use FindsChangedRecords;
    use HasCreator;
    use HasNumber;
    use Linkable;
    use OrdersById;
    use ProjectOrGlobalMembership;
    use Settles;
    use SharedWithComments;

    /**
     * The most characters a document's or a report's title holds.
     */
    public const int TITLE_CHARACTER_LIMIT = 240;

    /**
     * The most characters a document's or a report's abstract holds.
     */
    public const int ABSTRACT_CHARACTER_LIMIT = 1000;

    /**
     * The most characters the reason a document or a report is settled holds.
     */
    public const int SETTLEMENT_REASON_CHARACTER_LIMIT = 2000;

    protected $attributes = ['attention' => 'active'];

    protected function casts(): array
    {
        return [
            'attention' => AttentionStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new document by its author, numbered and announced; its first revision is added next and made current.
     */
    public static function create(Actor $author, ProjectOwner $owner): self
    {
        $document = new self();
        $document->assignOwner($owner);
        $document->creator_type = $author->actorType();
        $document->creator_id = $author->actorId();
        $document->saveAndAssert();
        $document->raise(new DocumentCreated($document->id, $document->number, ActorReference::of($author)));

        return $document;
    }

    // ----------[ Mutations ]----------

    /**
     * Makes the document's first revision its current one.
     */
    public function startWith(DocumentRevision $revision): void
    {
        $this->current_revision_id = $revision->id;
        $this->saveAndAssert();
        $this->raise(new DocumentFirstRevisionSet($this->id, $revision->id));
        $this->setRelation('currentRevision', $revision);
    }

    /**
     * Makes a closed draft's new revision the document's current one, brings a settled document back to attention
     * with its settlements kept, and announces the publication.
     */
    public function publish(DocumentRevision $revision): void
    {
        $this->current_revision_id = $revision->id;

        if ($this->attention === AttentionStatus::Settled) {
            $this->attention = AttentionStatus::Active;
        }

        $this->saveAndAssert();
        $this->setRelation('currentRevision', $revision);
        $this->raise(new DocumentPublished($this->id, $this->number, $revision->number));
    }

    // ----------[ Getters ]----------

    /**
     * The document's safe card for a share: its current closed revision's title, and that revision's number as the
     * published version.
     */
    public function shareCard(): ShareRecordCard
    {
        $this->assertHasCurrentRevision();
        $revision = $this->currentRevision;

        return new ShareRecordCard($this->shareIdentity(), $revision->title, (string) $revision->number);
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): DocumentResource
    {
        return DocumentResource::from($this);
    }

    /**
     * The document as a search found it: its card with an excerpt of the newest revision the search loaded into the
     * relation it searched.
     */
    public function searchResult(string $words, string $relation): PublicationCard
    {
        $matchingRevision = $this->foundRevision($relation);

        return PublicationCard::from([
            ...$this->card->all(),
            'excerpt' => $matchingRevision->excerptFor($words),
            'foundIn' => "revision {$matchingRevision->number}",
        ]);
    }

    /**
     * A published revision's text: the current one, or exactly the named revision number.
     */
    public function textVersion(string|null $version = null): TextVersion
    {
        $revision = $this->publishedRevisionOfVersion($version);

        return TextVersion::ofMarkdown((string) $revision->number, "Revision {$revision->number}", $revision->body);
    }

    /**
     * The draft kept on this document under this id, as recovery reads it; none when the document kept no such draft.
     *
     * @return Option<RetainedDraft>
     */
    public function retainedDraftOf(string $draftId): Option
    {
        return Option::fromValue($this->retainedDrafts()->forRecovery()->find($draftId));
    }

    /**
     * The view recovery reads of the draft kept on this document under this id; none when it kept no such draft.
     *
     * @return Option<RetainedDraftView>
     */
    public function retainedDraftViewOf(string $draftId): Option
    {
        return $this->retainedDraftOf($draftId)->map(static fn (RetainedDraft $draft) => $draft->view);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<PublicationCard, never>
     */
    protected function card(): Attribute
    {
        return Accessor::get(fn () => PublicationCard::ofDocument($this));
    }

    /**
     * @return Attribute<DockSuggestion, never>
     */
    protected function dockCard(): Attribute
    {
        return Accessor::get(fn () => DockSuggestion::ofDocument($this));
    }

    /**
     * @return Attribute<DocumentView, never>
     */
    protected function view(): Attribute
    {
        return Accessor::get(fn () => DocumentView::ofDocument($this));
    }

    /**
     * The open draft, none while nobody edits the document.
     *
     * @return Attribute<Option<DocumentDraft>, never>
     */
    protected function openDraft(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->draft));
    }

    // ----------[ Relations ]----------

    /**
     * The closes of the document, the last first.
     *
     * @return HasMany<DocumentClose, $this>
     */
    public function closesLastFirst(): HasMany
    {
        return $this->closes()->lastClosedFirst();
    }

    /**
     * The close of the draft that held this token, none when no such draft was closed.
     *
     * @return Option<DocumentClose>
     */
    public function closeWithToken(string $token): Option
    {
        $close = $this->closes()->withToken($token)->first();

        return Option::fromValue($close);
    }

    /**
     * The open draft under this token, none when the token names no open draft.
     *
     * @return Option<DocumentDraft>
     */
    public function draftWithToken(string $token): Option
    {
        return $this->open_draft->filter(static fn (DocumentDraft $draft) => $draft->token === $token);
    }

    public function isBeingEdited(): bool
    {
        return $this->draft()->exists();
    }

    /**
     * @return HasOne<DocumentDraft, $this>
     */
    public function draft(): HasOne
    {
        return $this->hasOne(DocumentDraft::class);
    }

    /**
     * @return HasMany<DocumentRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(DocumentRevision::class);
    }

    /**
     * The revision the document shows now: the last one published.
     *
     * @return BelongsTo<DocumentRevision, $this>
     */
    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(DocumentRevision::class, 'current_revision_id');
    }

    /**
     * @return BelongsTo<DocumentRevision, $this>
     */
    public function currentPublishedRevision(): BelongsTo
    {
        return $this->currentRevision()->closed();
    }

    /**
     * @return Option<DocumentRevision>
     */
    public function publishedRevisionAt(int $version): Option
    {
        $revision = $this->revisions()->closed()->numbered($version)->first();

        return Option::fromValue($revision);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a document without its current revision; every published document has one from the moment it is
     * created.
     *
     * @phpstan-assert !null $this->currentRevision
     *
     * @throws DocumentMissing
     */
    public function assertHasCurrentRevision(): void
    {
        if ($this->currentRevision === null) {
            throw DocumentMissing::numbered($this->number);
        }
    }

    /**
     * @phpstan-assert ?numeric-string $version
     *
     * @throws TextVersionUnavailable when the version is not a whole number
     */
    private static function assertValidVersion(string|null $version = null): void
    {
        if (! self::isValidVersion($version)) {
            throw TextVersionUnavailable::named($version);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The published revision of the version, the current published one when none is named.
     *
     * @throws TextVersionUnavailable
     */
    private function publishedRevisionOfVersion(string|null $version = null): DocumentRevision
    {
        self::assertValidVersion($version);

        $found = $this->findPublished($version);
        $missing = TextVersionUnavailable::named($version ?? 'current');

        return $found->getOrThrow($missing);
    }

    /**
     * @return Option<DocumentRevision>
     */
    private function findPublished(string|null $version = null): Option
    {
        if ($version === null) {
            return Option::fromValue($this->currentPublishedRevision);
        }

        return $this->publishedRevisionAt((int) $version);
    }

    /**
     * @phpstan-assert-if-false !=null $version
     */
    private static function isValidVersion(string|null $version = null): bool
    {
        return $version === null || ctype_digit($version);
    }

    /**
     * The newest revision a search loaded into the relation it searched.
     */
    private function foundRevision(string $relation): DocumentRevision
    {
        $matchingRevision = $this->matchingRevision($relation);
        $this->assertHasCurrentRevision();

        return $matchingRevision ?? $this->currentRevision;
    }

    /**
     * Whether the document has a published revision, so it may be shared.
     */
    public function isPublished(): bool
    {
        return $this->revisions()->closed()->exists();
    }

    /**
     * The refusal of a reference no record of this type has: by its number, or by its id.
     */
    public static function missingWithReference(int|string $reference): DocumentMissing
    {
        if (is_int($reference)) {
            return DocumentMissing::numbered($reference);
        }

        return DocumentMissing::identified($reference);
    }

    // ----------[ Scopes ]----------

    /**
     * The published documents and reports as library entries, one list read from both tables.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function libraryEntries(Builder $query): void
    {
        $query->asLibraryEntries()->unionAll(Report::query()->asLibraryEntries());
    }

    /**
     * The published documents as library entries: their type, id, the revision they show, attention and creation.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function asLibraryEntries(Builder $query): void
    {
        $query->sharedPublished()
            ->selectValue(LibraryEntry::DOCUMENT, 'type')
            ->addSelect(['id', 'current_revision_id as revision_id', 'attention', 'created_at']);
    }

    /**
     * Every document: documents are published to every signed-in actor.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function sharedPublished(Builder $query): void
    {
        $query->whereHas('revisions', fn (Builder $revisions) => $revisions->whereNotNull('closed_at'));
    }

    /**
     * Each document joined to its latest closed revision as published: its title, number and body, never a draft's.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withPublishedRevision(Builder $query): void
    {
        $published = DocumentRevision::query()->published();
        $query->joinSub($published, 'published', 'published.document_id', '=', 'documents.id');
    }

    /**
     * The rows of the given number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withNumber(Builder $query, int $number): void
    {
        $query->where('number', $number);
    }

    /**
     * The rows with their draft loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withDraftHeldBy(Builder $query, ActorReference $author): void
    {
        $query->whereHas('draft', static fn (Builder $draft) => $draft->withAuthorType($author->type)->ofAuthor($author->id));
    }

    /**
     * The documents with the current revision a card shows loaded, whole, so it becomes its resource.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withCurrentRevisionCard(Builder $query): void
    {
        $query->with('currentRevision');
    }

    private function matchingRevision(string $relation): DocumentRevision|null
    {
        if ($this->isNotRevisionRelation($relation)) {
            return $this->currentRevision;
        }

        return $this->revisions->sortByDesc('number')->first();
    }

    /**
     * The number group the record belongs to.
     *
     * @return BelongsTo<NumberGroup, $this>
     */
    public function numberGroup(): BelongsTo
    {
        return $this->belongsTo(NumberGroup::class, 'number_group_id');
    }

    /**
     * The closes of the record.
     *
     * @return HasMany<DocumentClose, $this>
     */
    public function closes(): HasMany
    {
        return $this->hasMany(DocumentClose::class, 'document_id');
    }

    /**
     * The retained drafts of the record.
     *
     * @return HasMany<RetainedDraft, $this>
     */
    public function retainedDrafts(): HasMany
    {
        return $this->hasMany(RetainedDraft::class, 'document_id');
    }

    private function isNotRevisionRelation(string $relation): bool
    {
        return $relation !== 'revisions';
    }
}
