<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Pages\PageDataResolver;
use App\Http\Pages\ReaderPage\ReaderPage;
use App\Support\MarkdownText;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Http\Layouts\Documents\ReportShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Data\ReportPageTargetData;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The report the page's address names, its text as safe HTML, and its tabs.
 *
 * @extends PageDataResolver<ReportPageTargetData>
 */
#[Scoped]
final class ReportPageTargetDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ChildPageRegistry $children,
        private readonly ReportPageRequest $request,
        private readonly ReportRepository $reports,
    ) {}

    protected function resolveValue(): ReportPageTargetData
    {
        $number = $this->request->targetNumber();
        $report = $this->reports->show($number);
        $bodyHtml = MarkdownText::body($report->body)->toSafeHtml();
        $page = ReaderPage::forRecord($report->title, $report->abstract);
        $routeValues = ['report' => $number];
        $tabs = $this->children->tabsOf(ReportShowPageLayout::class, $routeValues, (string) $number);

        return new ReportPageTargetData($report, $bodyHtml, $page, $tabs);
    }
}
