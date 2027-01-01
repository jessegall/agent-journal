<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentWorkSource;
use Domain\Core\Agents\Contracts\GoalItemSource;
use Domain\Core\Agents\Contracts\TakenOverGoalSource;
use Domain\Core\Agents\Dto\CoveredBrief;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\OpenWork;
use Override;

/**
 * The goals agents hold as unfinished work, read from their records, so an agent that drops out is started again.
 */
final readonly class HeldGoalWork implements AgentWorkSource
{
    public function __construct(
        private Journal $journal,
        private AgentHoldupReader $holdups,
        private CoveredBriefReader $covered,
    ) {}

    /**
     * {@inheritDoc}
     *
     * None for an agent that waits, and none for a goal that is paused or no longer needed.
     */
    #[Override]
    public function openWorkOf(array $actorIds): array
    {
        $going = array_values(array_diff($actorIds, $this->holdups->waitingAmong($actorIds)));

        if ($going === []) {
            return [];
        }

        $items = [];

        foreach ($this->journal->extensions()->implementing(GoalItemSource::class)->make() as $source) {
            $held = GoalSourceCall::answerOr(fn (): array => $source->items($going), []);

            $restarted = array_filter(
                GoalItem::needed($held),
                static fn (GoalItem $goal): bool => $goal->restartWords->isDefined() && $goal->waitReason->isEmpty(),
            );

            array_push($items, ...array_values($restarted));
        }

        return $this->workOf($items);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function takeOver(OpenWork $work): bool
    {
        return array_any(
            $this->journal->extensions()->implementing(TakenOverGoalSource::class)->make(),
            static fn (TakenOverGoalSource $source): bool => $source->takeOver($work),
        );
    }

    /**
     * The goals as work, each with the brief that asks for it.
     *
     * @param  list<GoalItem>  $items
     * @return list<OpenWork>
     */
    private function workOf(array $items): array
    {
        $briefs = [];
        $works = [];

        foreach ($items as $item) {
            $briefs[$item->actorId] ??= $this->covered->of($item->actorId);

            $brief = array_find(
                $briefs[$item->actorId],
                static fn (CoveredBrief $covering): bool => $covering->record->equals($item->record),
            );

            foreach ($item->restartWords as $words) {
                $works[] = new OpenWork(
                    $item->actorId,
                    $item->record,
                    $item->named($words),
                    ownerActorId: $item->ownerActorId,
                    rule: $item->rule,
                    isGoal: true,
                    coveredBy: Option::fromValue($brief)->map(static fn (CoveredBrief $of): string => $of->messageId),
                );
            }
        }

        return $works;
    }
}
