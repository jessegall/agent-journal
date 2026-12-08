<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * A document's Details tab: what needs attention and how it was settled.
 *
 * @extends PageDataResolver<RecordInspection>
 */
#[Scoped]
final class DocumentDetailsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly DocumentRepository $documents,
    ) {}

    protected function resolveValue(): RecordInspection
    {
        return $this->documents->inspect($this->request->targetNumber());
    }
}
