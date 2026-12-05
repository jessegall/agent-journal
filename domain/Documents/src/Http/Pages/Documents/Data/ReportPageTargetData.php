<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Data;

use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\ReaderPage\ReaderPage;
use Domain\Documents\Data\ReportView;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The report a report page is about: the report, its text as safe HTML, its header and the tabs it opens at.
 */
#[TypeScript]
final class ReportPageTargetData extends Data
{
    /**
     * @param  list<ChildPageTabData>  $tabs
     */
    public function __construct(
        public readonly ReportView $report,
        public readonly string $bodyHtml,
        public readonly ReaderPage $page,
        #[DataCollectionOf(ChildPageTabData::class)]
        public readonly array $tabs,
    ) {}
}
