<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Actors\ActorReference;
use App\Http\Navigation\Contracts\DeclaredPageCatalogue;
use App\Notifications\Contracts\NotificationTargetQuery;
use App\Notifications\Dtos\NotificationLink;
use App\Resolvers\Actors\ActorNameResolver;
use App\Support\ActorNameRegistry;
use App\Support\IdList;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\NumberedReportResolver;
use Illuminate\Support\Collection;

/**
 * A report-ready notification leads to the report's own page while the reader may read the report: its title as
 * plain text with the name of the subagent that filed it. A report out of sight is never named.
 *
 * @deprecated
 */
final readonly class ReportNotificationTargetSource implements NotificationTargetQuery
{
    public const string KEY = 'report';

    private const string REPORT_PAGE = 'documents.report';

    public function __construct(
        private DeclaredPageCatalogue $pages,
    ) {}

    public function linksFor(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $numbers = self::reportNumbers($flatIds);
        $reports = NumberedReportResolver::among($numbers)->resolve();

        $filers = self::filersOf($reports);
        $links = [];

        foreach ($reports as $report) {
            $links[(string) $report->number] = $this->linkOf($report, $filers);
        }

        return $links;
    }

    /**
     * The names of the actors who filed the reports.
     *
     * @param  Collection<int, Report>  $reports
     */
    private static function filersOf(Collection $reports): ActorNameRegistry
    {
        $creators = $reports->map(self::creatorOf(...));

        return ActorNameResolver::of([...$creators])->resolve();
    }

    private static function creatorOf(Report $report): ActorReference
    {
        return ActorReference::fromStored($report->creator_type, $report->creator_id);
    }

    /**
     * The link to the report's page, its title naming who filed it when the filer has a name.
     */
    private function linkOf(Report $report, ActorNameRegistry $filers): NotificationLink
    {
        $name = $filers->nameOf(self::creatorOf($report));
        $title = $name === null ? $report->title : "{$report->title}, from {$name}";
        $arguments = ['report' => (string) $report->number];

        return NotificationLink::toPage($this->pages, self::REPORT_PAGE, $arguments, $title, $report->project_id);
    }

    public function disclosesMissing(): bool
    {
        return false;
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return list<int>
     */
    private static function reportNumbers(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $numberStrings = array_filter($flatIds, ctype_digit(...));
        $selected = array_values($numberStrings);

        return array_map(intval(...), $selected);
    }
}
