<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\QueryLimit;
use Domain\Core\Agents\Contracts\GoalItemSource;
use Domain\Core\Agents\Dto\CoveredBrief;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Models\AgentAssignment;

/**
 * Reads which briefs of an agent are about a goal it holds.
 */
final readonly class CoveredBriefReader
{
    public function __construct(private Journal $journal) {}

    /**
     * Those briefs of the agent by their message. An agent with no brief about a record costs one look and no more.
     *
     * @param  string  $actorId
     * @return array<string, CoveredBrief>
     */
    public function of(string $actorId): array
    {
        $assignments = AgentAssignment::query()->forChildActor($actorId)->aboutARecord()->withoutRecordAnswer()
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get();

        if ($assignments->isEmpty()) {
            return [];
        }

        $goals = $this->goalsOf($actorId);
        $covered = [];

        foreach ($assignments as $assignment) {
            foreach ($assignment->origin_type as $type) {
                $key = "{$type}:{$assignment->origin_id->get()}:{$assignment->origin_holder_revision->get()}";

                if (isset($goals[$key])) {
                    $covered[$assignment->message_id] = new CoveredBrief(
                        $assignment->message_id,
                        $goals[$key]->record,
                        $goals[$key]->waitReason->isDefined(),
                        $goals[$key]->label,
                    );
                }
            }
        }

        return $covered;
    }

    /**
     * The goals the agent holds, each under its record and how often its holder changed.
     *
     * @param  string  $actorId
     * @return array<string, GoalItem>
     */
    private function goalsOf(string $actorId): array
    {
        $goals = [];

        foreach ($this->journal->extensions()->implementing(GoalItemSource::class)->make() as $source) {
            $held = GoalSourceCall::answerOr(fn (): array => $source->items([$actorId]), []);

            foreach (GoalItem::needed($held) as $goal) {
                $goals["{$goal->record->toText()}:{$goal->holderRevision}"] = $goal;
            }
        }

        return $goals;
    }
}
