<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Revision\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Data\RevisionView;
use Domain\Documents\Http\Requests\RevisionPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The saved revision of the document the revision page names.
 *
 * @extends PageDataResolver<RevisionView>
 */
#[Scoped]
final class RevisionDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DocumentRepository $documents,
        private readonly RevisionPageRequest $request,
    ) {}

    protected function resolveValue(): RevisionView
    {
        return $this->documents->revision($this->request->documentNumber(), $this->request->revisionNumber());
    }
}
