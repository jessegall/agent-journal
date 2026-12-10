<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Comments\Contracts\CommentSource;
use Domain\Comments\Data\RecordCommentsSectionData;
use Domain\Documents\Contracts\Documents\DocumentSource;
use Domain\Documents\Http\Pages\Documents\Data\DocumentCommentContextData;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Http\Resolvers\DocumentViewsResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * What a document's comments are drawn with: the address they are posted to, and the revision and read state they are
 * about. It reads no comment.
 *
 * @extends PageDataResolver<DocumentCommentContextData>
 */
#[Scoped]
final class DocumentCommentContextDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly DocumentSource $documents,
        private readonly CommentSource $comments,
        private readonly DocumentViewsResolver $reads,
    ) {}

    protected function resolveValue(): DocumentCommentContextData
    {
        $number = $this->request->targetNumber();
        $document = $this->documents->show($number);
        $section = RecordCommentsSectionData::ofVersion("doc {$number}", $this->reads->resolve(), $document->revision);

        return new DocumentCommentContextData($this->comments->commentAddress(), $section);
    }
}
