<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\Resolver;
use App\Records\Contracts\RecordRepository;
use App\Sharing\Contracts\ShareStatusQuery;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\RecordCommentsSectionData;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Data\DocumentCommentsSectionData;
use Domain\Documents\Http\Pages\Documents\Data\DocumentTextTabData;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Http\Resolvers\DocumentReadsResolver;
use Domain\Documents\Http\Support\DocumentFeedbackOffer;

/**
 * A document's Text tab: its lines with their comments, the record's comments, and whether it is shared publicly.
 *
 * @extends Resolver<DocumentTextTabData>
 */
final class DocumentTextTabResolver extends Resolver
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

    public function resolve(): DocumentTextTabData
    {
        $number = $this->request->targetNumber();
        $document = $this->documents->show($number);
        $reference = RecordReference::of('doc', $number);
        $identity = $this->records->identify($reference);
        $label = "doc {$number}";
        $comments = $this->comments->list($identity, $this->page->commentsPage());
        $feedback = $this->feedback->of($number);

        $lines = DocumentCommentsSectionData::of(
            $document->revision,
            $label,
            $this->comments->commentAddress(),
            $document->body,
            $comments,
            $feedback->recipients,
            $feedback->address,
        );

        $recordComments = RecordCommentsSectionData::from([
            'comments' => $comments,
            'target' => $label,
            'reads' => $this->reads->resolve(),
            'version' => $document->revision,
        ]);

        return new DocumentTextTabData($this->shares->isPubliclyShared($identity), $lines, $recordComments);
    }
}
