<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\States\GivenWorkState;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * The work a child agent was given and has not reported on, whole, in its overview.
 */
final readonly class AssignedWorkSection implements OverviewSection
{
    public function __construct(private KnownFrameReader $frames, private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('agents.overview.assigned_work');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 950;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $lines = [];

        foreach ($this->frames->statesLike($actor, GivenWorkState::class) as $state) {
            if ($state instanceof GivenWorkState && ! $state->isDone) {
                array_push($lines, ...$this->linesOf($state));
            }
        }

        return $lines;
    }

    /**
     * Where the work is, with the words of its first message and of the newest one a reply is due to.
     *
     * @param  GivenWorkState  $work
     * @return list<string>
     */
    private function linesOf(GivenWorkState $work): array
    {
        $where = __('agents.overview.assigned_work_line', [
            'inbox' => $work->inboxId,
            'message' => $work->owedMessageId,
        ]);

        $given = $this->inboxes->findMessages(MessageFilters::all()->only([$work->briefId, $work->owedMessageId]));

        return ["{$where}\n", ...$given->pluck('body')->values()->all()];
    }
}
