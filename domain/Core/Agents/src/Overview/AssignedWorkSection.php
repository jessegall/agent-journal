<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\States\GivenWorkState;
use Override;

/**
 * The work a child agent was given and has not reported on, in its overview: where it is and which messages hold its
 * words.
 */
final readonly class AssignedWorkSection implements OverviewSection
{
    public function __construct(private KnownFrameReader $frames) {}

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
     * Where the work is, and the messages to read for its words: the first one and the newest one a reply is due to.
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

        $messages = implode(', ', array_unique([$work->briefId, $work->owedMessageId]));

        return [$where, __('agents.overview.assigned_work_read', ['messages' => $messages])];
    }
}
