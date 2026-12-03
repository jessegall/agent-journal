<?php

declare(strict_types=1);

namespace App\Processes\Queries;

use App\Http\Navigation\Contracts\DeclaredPages;
use App\Notifications\Contracts\NotificationTargetQuery;
use App\Notifications\Data\NotificationLink;
use App\Processes\Concerns\LinksTargetsOneByOne;
use App\Processes\Data\RunOutcomeSummaryData;
use App\Processes\Repositories\Support\RunOutcomeSummaries;
use App\Projects\Data\ProjectSelection;
use PhpOption\Option;

/**
 * A run outcome notification leads to the run's outcome-only page while the reader may hear of the run: its
 * responsible actor, the user its request entitled, or a reader the actor-and-project policy lets read it. Its
 * title is the attempt's current result, so a corrected result shows on the same receipt.
 */
final readonly class RunNotificationTargetQuery implements NotificationTargetQuery
{
    use LinksTargetsOneByOne;

    public const string KEY = 'run';

    private const string OUTCOME_PAGE = 'processes.run-outcome';

    public function __construct(
        private RunOutcomeSummaries $summaries,
        private DeclaredPages $pages,
    ) {}

    /**
     * @return Option<NotificationLink>
     */
    private function linkFor(string $targetId): Option
    {
        return $this->summaries->summaryOf($targetId)->map($this->linkOf(...));
    }

    private function linkOf(RunOutcomeSummaryData $summary): NotificationLink
    {
        $address = $this->pages->addressOf(self::OUTCOME_PAGE, [
            'run' => $summary->runId,
            ProjectSelection::ADDRESS_PARAMETER => $summary->projectId,
        ]);

        return new NotificationLink($summary->label, $address);
    }

    public function disclosesMissing(): bool
    {
        return false;
    }
}
