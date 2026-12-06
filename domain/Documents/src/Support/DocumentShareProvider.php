<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\ShareBudget;
use App\Records\Contracts\ShareRecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Skills\Exceptions\ContentTooLarge;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\ShareContentRequest;
use App\Support\SharedContent;
use Domain\Comments\Contracts\PublicCommentRepository;
use Domain\Documents\Concerns\SharesPublishedRecords;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\DocumentRevisionResolver;

/**
 * Documents for a public share: a document discloses only its last closed revision, never a draft, and its body is
 * measured in the database before it is loaded.
 */
final readonly class DocumentShareProvider implements ShareRecordProvider
{
    use SharesPublishedRecords;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private DocumentRevisionResolver $revision,

        #[Resolver]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private PublicCommentRepository $comments,

    ) {}

    public function canDisclose(RecordIdentity $record): bool
    {
        return $record->type === Document::linkType() && $this->document->isSharedPublished($record->id)->resolve();
    }

    /**
     * @throws RecordUnavailable when the document is missing
     */
    public function ownerOf(RecordIdentity $record): ProjectOwner
    {
        $document = $this->document->ofId($record->id)->refusing(RecordUnavailable::forActor($record))->one()->resolve();

        return $document->projectOwner();
    }

    /**
     * @throws RecordUnavailable
     * @throws ContentTooLarge when the stored body is larger than a body may be
     */
    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent
    {
        $document = $this->cardQuery([$read->record->id])->firstOr(
            RecordUnavailable::throwing()->forActor($read->record),
        );

        $revisionId = (string) $document->current_revision_id;
        $bytes = $this->revision->bodyBytesFor($revisionId)->resolve();

        if ($bytes > MarkdownText::BODY_BYTES) {
            throw ContentTooLarge::field("body of doc {$document->number}", '1 MiB');
        }

        $budget->chargeText($bytes);

        $card = $document->share_card;
        $revisionBody = $this->revision->bodyFor($revisionId)->resolve();

        return new SharedContent(
            $card,
            $revisionBody,
        );
    }

    private function linkType(): string
    {
        return Document::linkType();
    }

    private function cardsOf(array $ids): array
    {
        return array_values(
            $this->cardQuery($ids)->get()->map(fn (Document $document) => $document->share_card)->all(),
        );
    }

    /**
     * The published documents of these ids with the card columns of their current closed revision.
     *
     * @param  list<string>  $ids
     * @return JournalBuilder<Document>
     */
    private function cardQuery(array $ids): JournalBuilder
    {
        return Document::query()->sharedPublished()->withCurrentRevisionCard()->whereKey($ids);
    }
}
