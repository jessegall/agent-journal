<?php

declare(strict_types=1);

namespace Domain\Documents\Queries;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorLabels;
use App\Http\Navigation\Contracts\DeclaredPages;
use App\Notifications\Contracts\NotificationTargetQuery;
use App\Notifications\Data\NotificationLink;
use App\Projects\Data\ProjectSelection;
use Domain\Documents\Models\Report;

/**
 * A report-ready notification leads to the report's own page while the reader may read the report: its title as
 * plain text with the name of the helper that filed it. A report out of sight is never named.
 */
final readonly class ReportNotificationTargetQuery implements NotificationTargetQuery
{
    public const string KEY = 'report';

    private const string REPORT_PAGE = 'documents.report';

    public function __construct(
        private DeclaredPages $pages,
        private ActorLabels $labels,
    ) {}

    public function linksFor(array $ids): array
    {
        $numbers = array_map(intval(...), array_values(array_filter($ids, ctype_digit(...))));
        $reports = Report::query()->sharedPublished()->withAnyNumber($numbers)->get();

        $creators = $reports->map(
            fn (Report $report) => ActorReference::fromStored($report->creator_type, $report->creator_id),
        );

        $actors = array_values($creators->all());

        $filers = $this->labels->labelsFor($actors);

        $links = [];

        foreach ($reports as $report) {
            $name = $filers->nameOf(ActorReference::fromStored($report->creator_type, $report->creator_id));

            $title = $name === null ? $report->title : "{$report->title}, from {$name}";

            $url = $this->pages->addressOf(self::REPORT_PAGE, [
                'report' => (string) $report->number,
                ProjectSelection::ADDRESS_PARAMETER => $report->project_id,
            ]);

            $links[(string) $report->number] = new NotificationLink(
                $title,
                $url,
            );
        }

        return $links;
    }

    public function disclosesMissing(): bool
    {
        return false;
    }
}
