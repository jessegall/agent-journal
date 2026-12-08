<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\RecordLinksSectionData;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * A report's Links tab: the records it links to, and the form that adds one.
 *
 * @extends PageDataResolver<RecordLinksSectionData>
 */
#[Scoped]
final class ReportLinksDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ReportPageRequest $request,
        private readonly ReportRepository $reports,
    ) {}

    protected function resolveValue(): RecordLinksSectionData
    {
        $number = $this->request->targetNumber();
        $links = $this->reports->links($number);

        return RecordLinksSectionData::from(['source' => "report {$number}", 'links' => $links]);
    }
}
