<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Support;

use App\Http\Data\RecordPanelData;
use App\Http\Pages\Home\Contracts\HomeSource;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Processes\Enums\Tone;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\ReporterRunResolver;

/**
 * Home's card for the newest update report the reporter filed, while that report is still open: Read opens it in a
 * side panel beside Home.
 */
final readonly class UpdateReportHomeSource implements HomeSource
{
    /**
     * The record type whose side panel shows a report.
     */
    public const string REPORT_RECORD_TYPE = 'documents.report';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ReporterRunResolver $run,

        // ----------[ Dependencies ]----------

        private ReportRepository $reports,

    ) {}

    public function needs(): array
    {
        $found = $this->run->newestFiled()->optional()->resolve();

        if ($found->isEmpty()) {
            return [];
        }

        $run = $found->get();

        $card = $this->reportCard($run);

        if (! self::needsAttention($card)) {
            return [];
        }

        return [$this->needOf($card)];
    }

    public function figures(): array
    {
        return [];
    }

    /** @phpstan-assert-if-true =PublicationCard $card */
    private static function needsAttention(PublicationCard|null $card = null): bool
    {
        return $card !== null && $card->attention === AttentionStatus::Active;
    }

    private function needOf(PublicationCard $card): HomeNeedData
    {
        $address = route('documents.report', ['report' => $card->number], false);

        $panel = RecordPanelData::from([
            'recordType' => self::REPORT_RECORD_TYPE,
            'recordKey' => $card->number,
            'label' => $card->title,
        ]);

        return HomeNeedData::from([
            'label' => 'Update report ready',
            'line' => $card->title,
            'actionLabel' => 'Read',
            'href' => $address,
            'tone' => Tone::Note,
            'panel' => $panel,
        ]);
    }

    private function reportCard(ReporterRun $run): PublicationCard|null
    {
        $reportId = $run->report_id;
        $cards = $this->reports->cardsOf([$reportId], '');

        return $cards[$reportId] ?? null;
    }
}
