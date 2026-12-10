<?php

declare(strict_types=1);

namespace App\Processes\Queries;

use App\Actors\Contracts\CurrentActor;
use App\Http\Navigation\Contracts\DeclaredPageCatalogue;
use App\Notifications\Contracts\NotificationTargetQuery;
use App\Notifications\Dtos\NotificationLink;
use App\Processes\Concerns\LinksTargetsOneByOne;
use App\Processes\Concerns\ResolvesRunOutcomeSummaries;
use App\Processes\Data\RunOutcomeSummaryData;
use PhpOption\Option;

/**
 * A run outcome notification leads to the run's outcome-only page while the reader may hear of the run: its
 * responsible actor, the user its request entitled, or a reader the actor-and-project policy lets read it. Its
 * title is the attempt's current result, so a corrected result shows on the same receipt.
 *
 * @deprecated
 */
final readonly class RunNotificationTargetQuery implements NotificationTargetQuery
{
    use LinksTargetsOneByOne;
    use ResolvesRunOutcomeSummaries;

    public const string KEY = 'run';

    private const string OUTCOME_PAGE = 'processes.run-outcome';

    public function __construct(
        private CurrentActor $actors,
        private DeclaredPageCatalogue $pages,
    ) {}

    /**
     * @return Option<NotificationLink>
     */
    private function linkFor(string $targetId): Option
    {
        $summary = self::outcomeSummaryFor($targetId, $this->actors->actor());

        return $summary->map($this->linkOf(...));
    }

    private function linkOf(RunOutcomeSummaryData $summary): NotificationLink
    {
        $arguments = ['run' => $summary->runId];
        $title = $summary->label;

        return NotificationLink::toPage($this->pages, self::OUTCOME_PAGE, $arguments, $title, $summary->projectId);
    }

    public function disclosesMissing(): bool
    {
        return false;
    }
}
