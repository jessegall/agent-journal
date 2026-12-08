<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Data\RevisionCard;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * A document's History tab: its first page of closed revisions.
 *
 * @extends PageDataResolver<list<RevisionCard>>
 */
#[Scoped]
final class DocumentHistoryDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly DocumentRepository $documents,
    ) {}

    /**
     * @return list<RevisionCard>
     */
    protected function resolveValue(): array
    {
        return $this->documents->revisions($this->request->targetNumber(), 1);
    }
}
