<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Http\Navigation\Enums\Icon;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\SummaryProvider;
use App\Records\Dtos\RecordSummary;
use App\Records\Dtos\SummaryLine;
use App\Records\Dtos\SummaryPage;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;

/**
 * Published documents as a short card shows them: the current title, the revision and where the document stands, with
 * its page. One is read by its id, a batch in one query with their current revisions.
 */
final readonly class DocumentSummaryReader implements SummaryProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private DocumentResolver $document,

    ) {}

    public function icon(): Icon
    {
        return Icon::Documents;
    }

    public function requireReadable(string $id): RecordSummary
    {
        $unavailable = RecordUnavailable::forModel(Document::class, $id);
        $document = $this->document->sharedWithIdAndCurrentRevision($id)->refusing($unavailable)->one()->resolve();

        return self::summary($document);
    }

    public function ownerOf(string $id): ProjectOwner
    {
        $document = $this->document->ofId($id)->refusing(RecordUnavailable::forModel(Document::class, $id))->one()->resolve();

        return $document->projectOwner();
    }

    public function visibleSummaries(array $ids): array
    {
        $documents = $this->document->sharedAmongWithCurrentRevision($ids)->many()->resolve();

        return array_values($documents->map(self::summary(...))->all());
    }

    private static function summary(Document $document): RecordSummary
    {
        $revision = $document->currentRevisionOrFail();

        return new RecordSummary(
            $document->id,
            $revision->title,
            $document->attention->standing(),
            [new SummaryLine('revision', "revision {$revision->number}")],
            page: new SummaryPage('documents.document', 'document', (string) $document->number),
        );
    }
}
