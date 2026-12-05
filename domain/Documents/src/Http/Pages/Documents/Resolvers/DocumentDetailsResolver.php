<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Http\Requests\DocumentPageRequest;

/**
 * A document's Details tab: what needs attention and how it was settled.
 *
 * @extends Resolver<RecordInspection>
 */
final class DocumentDetailsResolver extends Resolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly DocumentRepository $documents,
    ) {}

    public function resolve(): RecordInspection
    {
        return $this->documents->inspect($this->request->targetNumber());
    }
}
