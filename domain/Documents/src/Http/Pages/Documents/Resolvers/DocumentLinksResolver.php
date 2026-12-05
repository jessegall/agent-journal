<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Data\RecordLinksSectionData;
use Domain\Documents\Http\Requests\DocumentPageRequest;

/**
 * A document's Links tab: the records it links to, and the form that adds one.
 *
 * @extends Resolver<RecordLinksSectionData>
 */
final class DocumentLinksResolver extends Resolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly DocumentRepository $documents,
    ) {}

    public function resolve(): RecordLinksSectionData
    {
        $number = $this->request->targetNumber();
        $links = $this->documents->links($number);

        return new RecordLinksSectionData("doc {$number}", $links);
    }
}
