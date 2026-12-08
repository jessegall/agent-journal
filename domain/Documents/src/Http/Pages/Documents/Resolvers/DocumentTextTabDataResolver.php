<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\CommentList;
use Domain\Comments\Data\RecordCommentsSectionData;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Data\DocumentCommentsSectionData;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Http\Pages\Documents\Data\DocumentTextTabData;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Http\Resolvers\DocumentReadsResolver;
use Domain\Documents\Http\Sharing\ShareStatusQuery;
use Domain\Documents\Http\Support\DocumentFeedbackOffer;
use Illuminate\Container\Attributes\Scoped;

/**
 * A document's Text tab: its lines with their comments, the record's comments, and whether it is shared publicly.
 *
 * @extends PageDataResolver<DocumentTextTabData>
 */
#[Scoped]
final class DocumentTextTabDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly RecordPageRequest $page,
        private readonly DocumentRepository $documents,
        private readonly CommentRepository $comments,
        private readonly RecordRepository $records,
        private readonly ShareStatusQuery $shares,
        private readonly DocumentReadsResolver $reads,
        private readonly DocumentFeedbackOffer $feedback,
    ) {}

    protected function resolveValue(): DocumentTextTabData
    {
        $number = $this->request->targetNumber();
        $document = $this->documents->show($number);
        $identity = $this->documentIdentity($number);
        $label = "doc {$number}";
        $comments = $this->comments->list($identity, $this->page->commentsPage());
        $lines = $this->commentLines($document, $number, $label, $comments);

        $recordComments = $this->recordComments($label, $document);

        return new DocumentTextTabData($this->shares->isPubliclyShared($identity), $lines, $recordComments);
    }

    private function documentIdentity(int $number): RecordIdentity
    {
        $reference = RecordReference::of('doc', $number);

        return $this->records->identify($reference);
    }

    private function commentLines(
        DocumentView $document,
        int $number,
        string $label,
        CommentList $comments,
    ): DocumentCommentsSectionData {
        $feedback = $this->feedback->of($number);

        return DocumentCommentsSectionData::of(
            $document->revision,
            $label,
            $this->comments->commentAddress(),
            $document->body,
            $comments,
            $feedback->recipients,
            $feedback->address,
        );
    }

    private function recordComments(string $label, DocumentView $document): RecordCommentsSectionData
    {
        $reads = $this->reads->resolve();

        return RecordCommentsSectionData::ofVersion($label, $reads, $document->revision);
    }
}
