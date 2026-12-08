<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * A report's Details tab: what needs attention and how it was settled.
 *
 * @extends PageDataResolver<RecordInspection>
 */
#[Scoped]
final class ReportDetailsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ReportPageRequest $request,
        private readonly ReportRepository $reports,
    ) {}

    protected function resolveValue(): RecordInspection
    {
        return $this->reports->inspect($this->request->targetNumber());
    }
}
