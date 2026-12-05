<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\RecordLinksPartData;
use Domain\Documents\Http\Requests\ReportPageRequest;

/**
 * A report's Links tab: the records it links to, and the form that adds one.
 *
 * @extends Resolver<RecordLinksPartData>
 */
final class ReportLinksResolver extends Resolver
{
    public function __construct(
        private readonly ReportPageRequest $request,
        private readonly ReportRepository $reports,
    ) {}

    public function resolve(): RecordLinksPartData
    {
        $number = $this->request->targetNumber();
        $links = $this->reports->links($number);

        return new RecordLinksPartData("report {$number}", $links);
    }
}
