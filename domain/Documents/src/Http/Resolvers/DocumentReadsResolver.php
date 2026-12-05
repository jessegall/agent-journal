<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Records\Contracts\RecordRepository;
use App\Records\Reads\Contracts\TextRepository;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Http\Requests\RecordPageRequest;

/**
 * The extra reads a document's page asked for.
 */
final class DocumentReadsResolver extends RecordReadsResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly RecordRepository $records,
        RecordPageRequest $page,
        CommentRepository $comments,
        TextRepository $text,
    ) {
        parent::__construct($page, $comments, $text);
    }

    protected function record(): RecordIdentity
    {
        $reference = RecordReference::of('doc', $this->request->targetNumber());

        return $this->records->identify($reference);
    }
}
