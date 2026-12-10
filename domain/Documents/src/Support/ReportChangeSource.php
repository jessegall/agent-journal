<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Records\Contracts\ChangeSource;
use App\Support\Resolver\Attributes\Many;
use Carbon\CarbonImmutable;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Illuminate\Support\Collection;

/**
 * The reports made or changed in a window, each with its title.
 *
 * @deprecated
 */
final readonly class ReportChangeSource implements ChangeSource
{
    /**
     * @param  ReportResolver<Collection<int, Report>>  $reports
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private ReportResolver $reports,

    ) {}

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $changes = [];

        foreach ($this->reports->changedBetween($from, $until)->resolve() as $report) {
            $reference = "report {$report->number}";
            $changes[] = $report->changeSince($from, $reference, $report->title);
        }

        return $changes;
    }
}
