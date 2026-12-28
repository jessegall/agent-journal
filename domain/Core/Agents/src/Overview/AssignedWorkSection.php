<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\States\GivenWorkState;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Collection;
use Override;

/**
 * The work a child agent was given and has not reported on, whole, in its overview.
 */
final readonly class AssignedWorkSection implements OverviewSection
{
    /**
     * At most two messages per assignment, within the journal's 500-record query limit.
     */
    private const int WORK_PER_READ = 250;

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
        $work = [];

        foreach ($this->frames->statesLike($actor, GivenWorkState::class) as $state) {
            if ($state instanceof GivenWorkState && ! $state->isDone) {
                $work[] = $state;
            }
        }

        foreach (array_chunk($work, self::WORK_PER_READ) as $batch) {
            $ids = [];

            foreach ($batch as $state) {
                $ids[$state->briefId] = true;
                $ids[$state->owedMessageId] = true;
            }

            $filters = MessageFilters::all()->only(array_keys($ids));
            $messages = $this->inboxes->findMessages($filters);

            foreach ($batch as $state) {
                array_push($lines, ...$this->linesOf($state, $messages));
            }
        }

        return $lines;
    }

    /**
     * Where the work is, with the words of its first message and of the newest one a reply is due to.
     *
     * @param  GivenWorkState  $work
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return list<string>
     */
    private function linesOf(GivenWorkState $work, Collection $messages): array
    {
        $where = __('agents.overview.assigned_work_line', [
            'inbox' => $work->inboxId,
            'message' => $work->owedMessageId,
        ]);

        $given = $messages->only([$work->briefId, $work->owedMessageId]);

        return ["{$where}\n", ...$given->pluck('body')->values()->all()];
    }
}
