<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Records\Contracts\RecordRegistry;
use App\Support\RecordReference;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether the document the page names is shared publicly.
 */
#[Scoped]
final class DocumentPublicShareDataResolver extends RecordPublicShareDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        RecordRegistry $records,
    ) {
        parent::__construct($records);
    }

    protected function reference(): RecordReference
    {
        return RecordReference::of('doc', $this->request->targetNumber());
    }
}
