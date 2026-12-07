<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Document;

use App\Search\Contracts\SearchProvider;
use App\Search\Contracts\TieredSearch;
use App\Search\Dtos\AdmittedConstraint;
use App\Search\Dtos\BodyMatch;
use App\Search\Dtos\HitIdentity;
use App\Search\Dtos\RefreshCandidateQuery;
use App\Search\Dtos\SearchableBody;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;
use App\Search\Dtos\SearchResult;
use App\Search\Dtos\SearchText;
use App\Search\Dtos\TieredSearchSource;
use App\Search\Enums\ScoreTier;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use Domain\Documents\Dtos\PublicationLocation;
use Domain\Documents\Models\Document;

/**
 * Searches documents as published through the shared bounded tiered search: a reference such as doc 104 first, then
 * the published title, then the published body, whose hits name the revision and line they were found at. A draft's
 * words and title never reach it, since only the latest closed revision is read.
 */
final readonly class DocumentSearchProvider implements SearchProvider
{
    private const int EXCERPT_CONTEXT_CHARACTERS = 60;

    public function __construct(
        private DocumentSearchAccess $access,
        private DocumentReferenceRecognizer $recognizer,
        private TieredSearch $tiers,
    ) {}

    public function search(SearchQuery|RefreshCandidateQuery $query): SearchBatch
    {
        $constraints = $this->access->constraints($query->reader);

        if ($constraints->recordIds->hasNoneAllowed()) {
            return SearchBatch::nothing();
        }

        return $this->tiers->search($query, new TieredSearchSource(
            admitted: fn () => self::admitted($constraints),
            idColumn: 'documents.id',
            titleColumn: 'published.title',
            columns: ['documents.id', 'documents.number', 'published.title as title', 'published.number as revision'],
            titleOf: fn (Document $document) => (string) $document->getAttribute('title'),
            hitOf: self::hitOf(...),
            admitsOpen: fn (string $documentId) => $this->access->admitsOpen($query->reader, $documentId),
            referenceOf: fn (SearchQuery $requested, TieredSearchSource $documents): SearchResult|null => $this->tiers
                ->numberedReference($requested, $this->recognizer, $documents),
            body: new SearchableBody('published.body', self::bodyHit(...), self::currentLocation(...)),
        ));
    }

    /**
     * @return JournalBuilder<Document>
     */
    private static function admitted(AdmittedConstraint $constraints): JournalBuilder
    {
        return $constraints->applyTo(Document::query()->withPublishedRevision());
    }

    private static function hitOf(Document $document, ScoreTier $tier): SearchResult
    {
        $title = (string) $document->getAttribute('title');

        return SearchResult::shortened(
            $title,
            $tier === ScoreTier::Reference ? "Doc {$document->number}" : $title,
            new RecordIdentity(Document::linkType(), $document->id),
            $tier,
        );
    }

    private static function bodyHit(Document $document, BodyMatch $match): SearchResult
    {
        $excerpt = new PublicationLocation((int) $document->getAttribute('revision'), $match->line);
        $title = (string) $document->getAttribute('title');

        $matchExcerpt = $match->excerpt(self::EXCERPT_CONTEXT_CHARACTERS);

        return SearchResult::shortened(
            $title,
            $matchExcerpt,
            new RecordIdentity(Document::linkType(), $document->id),
            ScoreTier::BodyContains,
            $excerpt->location(),
        );
    }

    /**
     * A held excerpt as it stands now: the same line of the same published revision that still holds the words,
     * while the title holds no tier; null when a newer revision was published or the words left that line.
     */
    private static function currentLocation(
        Document $document,
        string $body,
        HitIdentity $held,
        SearchText $words,
    ): SearchResult|null {
        if (! PublicationLocation::isId($held->locationId)) {
            return null;
        }

        $location = PublicationLocation::fromId($held->locationId);
        $excerpt = $location->excerptOf($body);
        $current = $location->revision === (int) $document->getAttribute('revision');

        if (self::hasExcludedExcerpt($current, $words, $document, $excerpt)) {
            return null;
        }

        $column = $words->columnIn($excerpt);

        return self::bodyHit($document, new BodyMatch(
            $excerpt,
            $column,
            0,
            $location->line,
        ));
    }

    private static function hasExcludedExcerpt(
        bool $current,
        \App\Search\Dtos\SearchText $words,
        \Domain\Documents\Models\Document $document,
        string $excerpt,
    ): bool
    {
        return ! $current || $words->titleTier((string) $document->getAttribute('title')) !== null
            || ! $words->isFoundIn($excerpt);
    }
}
