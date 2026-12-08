<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Http\Resolvers\Text\RecordTextSource;
use App\Records\Contracts\RecordRepository;
use App\Support\Data\RecordIdentity;
use App\Support\RecordReference;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The extra reads a report's page asked for.
 */
#[Scoped]
final class ReportReadsResolver extends RecordReadsResolver
{
    public function __construct(
        private readonly ReportPageRequest $request,
        private readonly RecordRepository $records,
        RecordPageRequest $page,
        CommentRepository $comments,
        RecordTextSource $text,
    ) {
        parent::__construct($page, $comments, $text);
    }

    protected function record(): RecordIdentity
    {
        $reference = RecordReference::of('report', $this->request->targetNumber());

        return $this->records->identify($reference);
    }
}
