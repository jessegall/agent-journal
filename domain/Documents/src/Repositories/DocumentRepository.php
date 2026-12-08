<?php

declare(strict_types=1);

namespace Domain\Documents\Repositories;

use App\Records\Contracts\RecordRepository;
use App\Support\Data\TextSelection;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Contracts\Documents\DocumentRepository as DocumentResolverContract;
use Domain\Documents\Contracts\Drafts\DraftRepository;
use Domain\Documents\Data\CloseCard;
use Domain\Documents\Data\DocumentListSelection;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\PublicationList;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Data\RecordText;
use Domain\Documents\Data\RevisionView;
use Domain\Documents\Data\SettlementCard;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Exceptions\StaleRead;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentClose;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Models\RecordSettlement;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\PublishedDocumentResolver;
use Domain\Documents\Resolvers\RecordSettlementResolver;
use Domain\Documents\Support\DocumentRevisionReader;
use Domain\Documents\Support\Repositories\TextRepository;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as ModelCollection;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Support\Collection;

/**
 * The published documents, newest first, a page at a time, each with its current revision.
 */
#[Scoped]
final readonly class DocumentRepository implements DocumentResolverContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private DraftRepository $drafts,
        private RecordRepository $records,

    ) {}

    public function list(DocumentListSelection $filters): PublicationList
    {
        $size = $filters->pageSize()->records;
        $searched = $filters->revisions ? 'revisions' : 'currentRevision';
        $words = $filters->searchWords();

        $matches = $this->matching($filters);

        $documents = (clone $matches)
            ->when(
                $filters->searches(),
                fn (Builder $query) => $query->withCurrentRevision(),
                fn (Builder $query) => $query->withCurrentRevisionCard(),
            )
            ->when(
                $filters->searches() && $filters->revisions,
                fn (Builder $query) => self::withMatchedRevisions($query, $words->get()),
            )
            ->when(
                $filters->after !== null,
                fn (Builder $query) => $query->where('id', '<', $filters->after),
                fn (Builder $query) => $query->offset(($filters->page - 1) * $size),
            )
            ->newestFirst()
            ->limit($size + 1)
            ->get();

        return $this->publicationPage($documents, $matches, $filters, $size, $searched);
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, PublicationCard>
     */
    public function cardsOf(array $ids, string $words): array
    {
        if (! $this->hasWords($words)) {
            $documents = $this->document->amongWithRevisionCards($ids)->many()->resolve();

            return $documents->mapWithKeys(fn (Document $document) => [$document->id => $document->card])->all();
        }

        $documents = $this->document->amongWithCurrentRevision($ids)->many()->resolve();

        return $documents->mapWithKeys(
            fn (Document $document) => [$document->id => $document->searchResult($words, 'currentRevision')],
        )->all();
    }

    /**
     * @return Builder<Document>
     */
    private function matching(DocumentListSelection $filters): Builder
    {
        $words = $filters->searchWords();

        return Document::query()->sharedPublished()->inAttention($filters->attention->state())
            ->when(
                $filters->searches() && $filters->revisions,
                fn (Builder $query) => self::whereRevisionMatches($query, $words->get()),
            )
            ->when(
                $filters->searches() && ! $filters->revisions,
                fn (Builder $query) => self::whereCurrentRevisionMatches($query, $words->get()),
            );
    }

    public function revisions(int $number, int $page): array
    {
        $document = PublishedDocumentResolver::of($number)->resolve();

        $revisions = $document->revisions()->closed()->byNumber()->forPage($page, 50)->get();

        return array_values($revisions->map(fn (DocumentRevision $revision) => $revision->card)->all());
    }

    public function revision(int $documentNumber, int $revisionNumber): RevisionView
    {
        $document = PublishedDocumentResolver::of($documentNumber)->resolve();

        $revision = $document->revisions()->closed()->numbered($revisionNumber)->firstOr(
            DocumentMissing::throwing()->numbered($documentNumber),
        );

        return $revision->view($document);
    }

    public function read(
        int $number,
        TextSelection $selection,
        int|null $revision = null,
        int|null $expectedRevision = null,
    ): RecordText {
        $document = PublishedDocumentResolver::of($number)->resolve();
        $current = DocumentRevisionReader::current($document)->number;

        if ($this->hasChangedRevision($expectedRevision, $current)) {
            throw StaleRead::revision($expectedRevision, $current);
        }

        $publishedRevision = $document->revisions()->closed()->numbered($revision ?? $current)->firstOr(
            DocumentMissing::throwing()->numbered($number),
        );

        return TextRepository::read("doc {$number}", $publishedRevision, $selection);
    }

    public function show(int $number): DocumentView
    {
        return PublishedDocumentResolver::of($number)->resolve()->view;
    }

    /**
     * Only the closed revisions whose text holds the words.
     *
     * @param  Builder<DocumentRevision>|HasOneOrMany<DocumentRevision, Document, mixed>  $revisions
     */
    private static function closedMatching(Builder|HasOneOrMany $revisions, string $words): void
    {
        $revisions->whereNotNull('closed_at')->matchingText($words);
    }

    public function inspect(int $number): RecordInspection
    {
        $document = PublishedDocumentResolver::of($number)->resolve();

        return RecordInspection::from([
            'label' => "doc {$number}",
            'attention' => $document->attention,
            'editing' => $this->drafts->stateOf($number),
            'settlements' => self::settlementCardsOf($document::linkType(), $document->id),
            'closes' => self::closeCardsOf($document->id),
            'links' => $this->records->linkedCards($document),
        ]);
    }

    public function links(int $number): array
    {
        $document = PublishedDocumentResolver::of($number)->resolve();

        return $this->records->linkedCards($document);
    }

    /**
     * Only the documents whose current revision is closed and holds the words.
     *
     * @param  Builder<Document>  $documents
     */
    private static function whereCurrentRevisionMatches(Builder $documents, string $words): void
    {
        $revisionIds = DocumentRevision::query()->closed()->matchingText($words)->keys();

        $documents->whereIn('current_revision_id', $revisionIds);
    }

    /**
     * Each document of the page as its card, or as a search result that shows where the words matched.
     *
     * @param  Collection<int, Document>  $page
     * @return Collection<int, mixed>
     */
    private function recordsOf(Collection $page, DocumentListSelection $filters, string $searched): Collection
    {
        if (! $filters->searches()) {
            return $page->map(fn (Document $document) => $document->card);
        }

        $words = $filters->searchWords()->get();

        return $page->map(fn (Document $document) => $document->searchResult($words, $searched));
    }

    /**
     * The documents with only their closed revisions that hold the words loaded.
     *
     * @param  Builder<Document>  $documents
     */
    private static function withMatchedRevisions(Builder $documents, string $words): void
    {
        $documents->with(['revisions' => fn (HasOneOrMany $revisions) => self::closedMatching($revisions, $words)]);
    }

    /**
     * The documents with a closed revision that holds the words.
     *
     * @param  Builder<Document>  $documents
     */
    private static function whereRevisionMatches(Builder $documents, string $words): void
    {
        $documents->whereHas('revisions', fn (Builder $revisions) => self::closedMatching($revisions, $words));
    }

    /**
     * @param  ModelCollection<int, Document>  $documents
     * @param  Builder<Document>  $matches
     */
    private function publicationPage(
        ModelCollection $documents,
        Builder $matches,
        DocumentListSelection $filters,
        int $size,
        string $searched,
    ): PublicationList {
        $page = $documents->take($size);

        $founds = $this->recordsOf($page, $filters, $searched);

        $listed = array_values($founds->all());
        $lastId = $page->last()?->id;
        $fetchedCount = $documents->count();
        $total = $matches->count();

        return PublicationList::ofPage($listed, $filters->page, $fetchedCount, $size, $lastId, $total);
    }

    /**
     * How a document or report was settled, in order.
     *
     * @return list<SettlementCard>
     */
    public static function settlementCardsOf(string $type, string $id): array
    {
        $settlements = RecordSettlementResolver::onRecord($type, $id)->many()->resolve();

        return [...$settlements->map(static fn (RecordSettlement $settlement) => $settlement->card)];
    }

    /**
     * How the document's drafts ended, newest first.
     *
     * @return list<CloseCard>
     */
    private static function closeCardsOf(string $documentId): array
    {
        $closes = DocumentResolver::one($documentId)->resolve()->closesLastFirst;

        return [...$closes->map(static fn (DocumentClose $close) => $close->card)];
    }

    /** @phpstan-assert-if-true !'' $words */
    private function hasWords(string $words): bool
    {
        return $words !== '';
    }

    /** @phpstan-assert-if-true !=null $expectedRevision */
    private function hasChangedRevision(int|null $expectedRevision, int $current): bool
    {
        return $expectedRevision !== null && $expectedRevision !== $current;
    }
}
