<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Loaders;

use App\Support\MarkdownText;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\ReportPanelData;
use Domain\Documents\Data\ReportPanelInput;

/**
 * Reads one report for a side panel, such as the update report Home opens beside it.
 */
final readonly class ReportPanelLoader
{
    public function __construct(private ReportRepository $reports) {}

    public function __invoke(ReportPanelInput $input): ReportPanelData
    {
        $report = $this->reports->show($input->number());

        return ReportPanelData::from([
            'number' => $report->number,
            'title' => $report->title,
            'filedAt' => $report->filedAt,
            'bodyHtml' => MarkdownText::body($report->body)->toSafeHtml(),
        ]);
    }
}
