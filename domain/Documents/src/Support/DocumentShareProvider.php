<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Models\Support\JournalBuilder;
use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\ShareBudget;
use App\Records\Contracts\ShareRecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Skills\Exceptions\ContentTooLarge;
use App\Support\Data\RecordIdentity;
use App\Support\IdList;
use App\Support\MarkdownText;
use App\Support\ShareContentRequest;
use App\Support\SharedContent;
use Domain\Documents\Concerns\SharesPublishedRecords;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;

/**
 * Documents for a public share: a document discloses only its last closed revision, never a draft, and its body is
 * measured in the database before it is loaded.
 *
 * @deprecated
 */
final readonly class DocumentShareProvider implements ShareRecordProvider
{
    use SharesPublishedRecords;

    public function canDisclose(RecordIdentity $record): bool
    {
        $document = DocumentResolver::option($record->id)->resolve();

        return $record->type === Document::linkType() && $document->filter(self::isPublished(...))->isDefined();
    }

    /**
     * @throws RecordUnavailable when the document is missing
     */
    public function ownerOf(RecordIdentity $record): ProjectOwner
    {
        $document = DocumentResolver::option($record->id)->resolve()->getOrThrow(RecordUnavailable::forActor($record));

        return $document->projectOwner();
    }

    /**
     * @throws RecordUnavailable
     * @throws ContentTooLarge when the stored body is larger than a body may be
     */
    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent
    {
        $document = $this->cardQuery($read->record->id)->firstOr(
            RecordUnavailable::throwing()->forActor($read->record),
        );

        $revisionBody = $document->load('currentRevision')->currentRevision->body;
        $bytes = strlen($revisionBody);

        if ($bytes > MarkdownText::BODY_BYTES) {
            throw ContentTooLarge::field("body of doc {$document->number}", '1 MiB');
        }

        $budget->chargeText($bytes);

        $card = $document->shareCard();

        return new SharedContent(
            $card,
            $revisionBody,
        );
    }

    private function linkType(): string
    {
        return Document::linkType();
    }

    private function cardsOf(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        return array_values(
            $this->cardQuery($flatIds)->get()->map(fn (Document $document) => $document->shareCard())->all(),
        );
    }

    /**
     * The published documents of these ids with the card columns of their current closed revision.
     *
     * @param  string|list<string>  ...$ids
     * @return JournalBuilder<Document>
     */
    private function cardQuery(array|string ...$ids): JournalBuilder
    {
        $flatIds = IdList::flatten($ids);

        return Document::query()->sharedPublished()->withCurrentRevisionCard()->whereKey($flatIds);
    }

    private static function isPublished(Document $document): bool
    {
        return $document->isPublished();
    }
}
