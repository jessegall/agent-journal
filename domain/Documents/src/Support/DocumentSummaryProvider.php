<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Http\Navigation\Enums\Icon;
use App\Records\Contracts\SummaryProvider;
use App\Records\Dtos\RecordSummary;
use App\Records\Dtos\SummaryLine;
use App\Records\Dtos\SummaryPage;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\IdList;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Published documents as a short card shows them: the current title, the revision and where the document stands, with
 * its page. One is read by its id, a batch in one query with their current revisions.
 */
final readonly class DocumentSummaryProvider implements SummaryProvider
{
    public function icon(): Icon
    {
        return Icon::Documents;
    }

    public function requireReadable(string $id): RecordSummary
    {
        $summaries = $this->visibleSummaries($id);

        $isUnavailable = $summaries === [];

        if ($isUnavailable) {
            throw RecordUnavailable::forModel(Document::class, $id);
        }

        return $summaries[0];
    }

    public function visibleSummaries(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $shared = DocumentResolver::collection($flatIds)->sharedPublished();
        $resolved = $shared->ignoringMissing()->resolve();
        $documents = EloquentCollection::make($resolved->all())->load('currentRevision');

        return [...$documents->map(self::summary(...))];
    }

    private static function summary(Document $document): RecordSummary
    {
        $document->assertHasCurrentRevision();
        $revision = $document->currentRevision;

        return new RecordSummary(
            $document->id,
            $revision->title,
            $document->attention->standing(),
            [new SummaryLine('revision', "revision {$revision->number}")],
            page: new SummaryPage('documents.document', 'document', (string) $document->number),
        );
    }
}
