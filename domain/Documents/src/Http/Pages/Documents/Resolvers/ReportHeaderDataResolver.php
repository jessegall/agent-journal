<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Pages\ReaderPage\ReaderPage;
use Domain\Documents\Contracts\Reports\ReportSource;
use Domain\Documents\Http\Layouts\Documents\ReportShowPageLayout;
use Domain\Documents\Http\Pages\Documents\Data\RecordHeaderData;
use Domain\Documents\Http\Requests\ReportPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The report the page's address names: its number, title, abstract and tabs.
 */
#[Scoped]
final class ReportHeaderDataResolver extends RecordHeaderDataResolver
{
    public function __construct(
        ChildPageRegistry $children,
        private readonly ReportPageRequest $request,
        private readonly ReportSource $reports,
    ) {
        parent::__construct($children);
    }

    protected function resolveValue(): RecordHeaderData
    {
        $number = $this->request->targetNumber();
        $report = $this->reports->show($number);
        $page = ReaderPage::forRecord($report->title, $report->abstract);
        $tabs = $this->tabsOf(ReportShowPageLayout::class, 'report', $number);

        return new RecordHeaderData($report->number, $report->attention, $page, $tabs);
    }
}
