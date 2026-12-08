<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Records\Contracts\ChangeSource;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Carbon\CarbonImmutable;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Illuminate\Support\Collection;

/**
 * The reports made or changed in a window, each with its title.
 */
final readonly class ReportChangeSource implements ChangeSource
{
    /**
     * @param  ReportResolver<Collection<int, Report>>  $reports
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ReportResolver::CHANGED_BETWEEN, new Bind('from', 'window'), new Bind('until', 'window'))]
        private ReportResolver $reports,

    ) {}

    public function changesBetween(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $changes = [];

        foreach ($this->reports->resolve() as $report) {
            $reference = "report {$report->number}";
            $changes[] = $report->changeSince($from, $reference, $report->title);
        }

        return $changes;
    }
}
