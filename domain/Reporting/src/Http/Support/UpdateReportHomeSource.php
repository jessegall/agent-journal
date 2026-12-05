<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Support;

use App\Http\Pages\Home\Contracts\HomeSource;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Processes\Enums\Tone;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Reporting\Models\ReporterRun;

/**
 * Home's card for the newest update report the reporter filed, while that report is still open: a click opens it in
 * the report reader.
 */
final readonly class UpdateReportHomeSource implements HomeSource
{
    public function __construct(private ReportRepository $reports) {}

    public function needs(): array
    {
        $run = ReporterRun::findNewestFiled();

        if ($run === null) {
            return [];
        }

        $cards = $this->reports->cardsOf([$run->report_id], '');
        $card = $cards[$run->report_id] ?? null;

        if ($card === null || $card->attention !== AttentionStatus::Active) {
            return [];
        }

        return [$this->needOf($card)];
    }

    public function figures(): array
    {
        return [];
    }

    private function needOf(PublicationCard $card): HomeNeedData
    {
        $address = route('documents.report', ['report' => $card->number], false);

        return new HomeNeedData('Update report ready', $card->title, 'Read', $address, Tone::Note);
    }
}
