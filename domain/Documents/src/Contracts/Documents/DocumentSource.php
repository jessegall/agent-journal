<?php

declare(strict_types=1);

namespace Domain\Documents\Contracts\Documents;

use App\Records\Pages\Data\RecordCard;
use App\Support\Data\TextSelection;
use App\Support\Text\Exceptions\SectionMissing;
use Domain\Documents\Data\DocumentListSelection;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\PublicationList;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Data\RecordText;
use Domain\Documents\Data\RevisionCard;
use Domain\Documents\Data\RevisionView;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Exceptions\StaleRead;

/**
 * Reads the published documents: a page of them, or one by its number with its current text.
 *
 * @deprecated
 */
interface DocumentSource
{
    /**
     * The documents that match the filters.
     */
    public function list(DocumentListSelection $filters): PublicationList;

    /**
     * The cards of these published documents by id, or with words given each as a search result that shows where they
     * matched.
     *
     * @param  string|list<string>  ...$ids
     * @return array<string, PublicationCard>
     */
    public function cardsOf(string $words, array|string ...$ids): array;

    /**
     * @throws DocumentMissing
     */
    public function show(int $number): DocumentView;

    /**
     * A bounded read of one revision, the current one unless named; a read that continues one started on another
     * revision is refused.
     *
     * @throws DocumentMissing|StaleRead|SectionMissing
     */
    public function read(
        int $number,
        TextSelection $selection,
        int|null $revision = null,
        int|null $expectedRevision = null,
    ): RecordText;

    /**
     * The revisions of a document in number order, a page of 50 at a time.
     *
     * @return list<RevisionCard>
     *
     * @throws DocumentMissing
     */
    public function revisions(int $documentNumber, int $page): array;

    /**
     * @throws DocumentMissing
     */
    public function revision(int $documentNumber, int $revisionNumber): RevisionView;

    /**
     * @throws DocumentMissing
     */
    public function inspect(int $number): RecordInspection;

    /**
     * The records linked to this one that the actor may see.
     *
     * @return list<RecordCard>
     */
    public function links(int $number): array;
}
