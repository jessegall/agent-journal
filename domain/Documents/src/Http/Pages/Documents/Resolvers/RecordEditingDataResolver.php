<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Documents\Contracts\Drafts\DraftSource;
use Domain\Documents\Data\DraftState;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * Who edits the document the page names, apart from its header.
 *
 * @extends PageDataResolver<DraftState>
 */
#[Scoped]
final class RecordEditingDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly DocumentPageRequest $request,
        private readonly DraftSource $drafts,
    ) {}

    protected function resolveValue(): DraftState
    {
        return $this->drafts->stateOf($this->request->targetNumber());
    }
}
