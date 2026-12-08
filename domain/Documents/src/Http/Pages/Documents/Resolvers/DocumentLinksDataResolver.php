<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Data\RecordLinksSectionData;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * A document's Links tab: the records it links to, and the form that adds one.
 *
 * @extends PageDataResolver<RecordLinksSectionData>
 */
#[Scoped]
final class DocumentLinksDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly DocumentRepository $documents,
    ) {}

    protected function resolveValue(): RecordLinksSectionData
    {
        $number = $this->request->targetNumber();
        $links = $this->documents->links($number);

        return RecordLinksSectionData::from(['source' => "doc {$number}", 'links' => $links]);
    }
}
