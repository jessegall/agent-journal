<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Http\Requests\ReportPageRequest;

/**
 * A report's Details tab: what needs attention and how it was settled.
 *
 * @extends Resolver<RecordInspection>
 */
final class ReportDetailsResolver extends Resolver
{
    public function __construct(
        private readonly ReportPageRequest $request,
        private readonly ReportRepository $reports,
    ) {}

    public function resolve(): RecordInspection
    {
        return $this->reports->inspect($this->request->targetNumber());
    }
}
