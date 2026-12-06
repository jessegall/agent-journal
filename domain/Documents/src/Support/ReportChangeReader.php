<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Records\Contracts\ChangeSource;
use Carbon\CarbonImmutable;
use Domain\Documents\Models\Report;

/**
 * The reports filed or changed in a window, each with its title.
 */
final readonly class ReportChangeReader implements ChangeSource
{
    public const int CHANGE_LIMIT = 200;

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $changes = [];

        foreach (Report::findChangedBetween($from, $until, self::CHANGE_LIMIT) as $report) {
            $reference = "report {$report->number}";
            $changes[] = $report->changeSince($from, $reference, $report->title);
        }

        return $changes;
    }
}
