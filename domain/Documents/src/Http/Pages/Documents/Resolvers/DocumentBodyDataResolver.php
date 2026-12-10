<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Documents\Contracts\Documents\DocumentSource;
use Domain\Documents\Http\Pages\Documents\Data\DocumentBodyData;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Support\MarkdownBlockParser;
use Illuminate\Container\Attributes\Scoped;

/**
 * The text of the document the page names, read into the blocks the reader draws, with its revision.
 *
 * @extends PageDataResolver<DocumentBodyData>
 */
#[Scoped]
final class DocumentBodyDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly DocumentSource $documents,
    ) {}

    protected function resolveValue(): DocumentBodyData
    {
        $document = $this->documents->show($this->request->targetNumber());

        return new DocumentBodyData($document->revision, MarkdownBlockParser::of($document->body));
    }
}
