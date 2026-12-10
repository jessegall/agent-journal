<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Loaders;

use Domain\Documents\Contracts\Reports\ReportSource;
use Domain\Documents\Data\ReportPanelData;
use Domain\Documents\Data\ReportPanelInput;

/**
 * Reads one report for a side panel, such as the update report Home opens beside it.
 *
 * @deprecated
 */
final readonly class ReportPanelLoader
{
    public function __construct(private ReportSource $reports) {}

    public function __invoke(ReportPanelInput $input): ReportPanelData
    {
        return ReportPanelData::fromReportView($this->reports->show($input->number()));
    }
}
