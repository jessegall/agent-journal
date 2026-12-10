<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Records\Contracts\RecordRegistry;
use App\Support\RecordReference;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether the report the page names is shared publicly.
 */
#[Scoped]
final class ReportPublicShareDataResolver extends RecordPublicShareDataResolver
{
    public function __construct(
        private readonly ReportPageRequest $request,
        RecordRegistry $records,
    ) {
        parent::__construct($records);
    }

    protected function reference(): RecordReference
    {
        return RecordReference::of('report', $this->request->targetNumber());
    }
}
