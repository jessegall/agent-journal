<?php

declare(strict_types=1);

namespace Domain\Documents\Queries;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorBatchLabelProvider;
use App\Http\Navigation\Contracts\DeclaredPageCatalogue;
use App\Notifications\Contracts\NotificationTargetQuery;
use App\Notifications\Dtos\NotificationLink;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;

/**
 * A report-ready notification leads to the report's own page while the reader may read the report: its title as
 * plain text with the name of the subagent that filed it. A report out of sight is never named.
 */
final readonly class ReportNotificationTargetQuery implements NotificationTargetQuery
{
    public const string KEY = 'report';

    private const string REPORT_PAGE = 'documents.report';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ReportResolver $report,

        // ----------[ Dependencies ]----------

        private DeclaredPageCatalogue $pages,
        private ActorBatchLabelProvider $labels,

    ) {}

    public function linksFor(array $ids): array
    {
        $numbers = self::reportNumbers($ids);
        $reports = $this->report->sharedPublishedNumbered($numbers)->many()->resolve();

        $creators = $reports->map(
            fn (Report $report) => ActorReference::fromStored($report->creator_type, $report->creator_id),
        );

        $actors = array_values($creators->all());

        $filers = $this->labels->labelsFor($actors);

        $links = [];

        foreach ($reports as $report) {
            $name = $filers->nameOf(ActorReference::fromStored($report->creator_type, $report->creator_id));

            $title = $name === null ? $report->title : "{$report->title}, from {$name}";

            $url = $this->pages->addressOf(self::REPORT_PAGE, ['report' => (string) $report->number]);

            $links[(string) $report->number] = new NotificationLink(
                $title,
                $url,
                $report->project_id,
            );
        }

        return $links;
    }

    public function disclosesMissing(): bool
    {
        return false;
    }

    /**
     * @param  list<string>  $ids
     * @return list<int>
     */
    private static function reportNumbers(array $ids): array
    {
        $numberStrings = array_filter($ids, ctype_digit(...));
        $selected = array_values($numberStrings);

        return array_map(intval(...), $selected);
    }
}
