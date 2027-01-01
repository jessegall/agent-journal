<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Contracts\PositionedGoalSource;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\GoalCurrent;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalPosition;
use Domain\Core\Agents\Dto\GoalStanding;
use Domain\Core\Agents\Dto\GoalWork;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Exceptions\TooManyGoalTargets;
use Domain\Core\Agents\Messages\RequiredGoalWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Reads where goals stand: the duties of their holders come first, then each kind counts its own goals.
 */
final readonly class GoalPositionReader implements Contracts\GoalPositionReader
{
    /**
     * The most goals one read takes.
     */
    private const int TARGET_LIMIT = 100;

    public function __construct(
        private Journal $journal,
        private CurrentActor $current,
        private RequiredGoals $required,
        private RequiredGoalWriter $writer,
        private InboxesApi $inboxes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(GoalItem $goal): Option
    {
        return Option::fromArraysValue($this->readMany([$goal]), $goal->record->toText());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readMany(array $goals): array
    {
        $targets = [];

        foreach ($goals as $goal) {
            $targets[$goal->record->toText()] = $goal;
        }

        if (count($targets) > self::TARGET_LIMIT) {
            throw TooManyGoalTargets::above(self::TARGET_LIMIT);
        }

        if ($targets === []) {
            return [];
        }

        return $this->positionsOf(array_values($targets));
    }

    /**
     * The position of each target that has one.
     *
     * @param  list<GoalItem>  $targets
     * @return array<string, GoalPosition>
     */
    private function positionsOf(array $targets): array
    {
        $viewer = $this->current->actor();
        $holderIds = array_map(static fn (GoalItem $goal): string => $goal->actorId, $targets);
        $duties = $this->required->ofEach(array_values(array_unique($holderIds)));
        $visible = $this->visibleInboxesAmong($viewer, $duties);
        $covered = self::coveredBy($duties);
        $kinds = $this->standingsBy($viewer, $targets, $covered);
        $positions = [];

        foreach ($targets as $target) {
            $key = $target->record->toText();
            $standings = self::standingsOf($kinds, $key);

            if (! array_any($standings, static fn (GoalStanding $standing): bool => $standing->isHeld)) {
                continue;
            }

            $owed = $duties[$target->actorId];

            $positions[$key] = new GoalPosition(
                self::aheadOf($target, $owed, $visible, $standings),
                $this->currentOf($owed, $visible, $standings),
            );
        }

        return $positions;
    }

    /**
     * What each kind knows of the target.
     *
     * @param  list<array<string, GoalStanding>>  $kinds
     * @param  string  $key  the record of the target as text
     * @return list<GoalStanding>
     */
    private static function standingsOf(array $kinds, string $key): array
    {
        $standings = [];

        foreach ($kinds as $kind) {
            foreach (Option::fromArraysValue($kind, $key) as $standing) {
                $standings[] = $standing;
            }
        }

        return $standings;
    }

    /**
     * The standings of every kind.
     *
     * @param  Actor  $viewer
     * @param  list<GoalItem>  $targets
     * @param  list<string>  $covered
     * @return list<array<string, GoalStanding>>
     */
    private function standingsBy(Actor $viewer, array $targets, array $covered): array
    {
        $kinds = [];

        foreach ($this->journal->extensions()->implementing(PositionedGoalSource::class)->make() as $source) {
            $kinds[] = GoalSourceCall::answerOr(
                fn (): array => $source->standingsOf($viewer, $targets, $covered),
                [],
            );
        }

        return $kinds;
    }

    /**
     * The chats of the duties that the viewer may read.
     *
     * @param  Actor  $viewer
     * @param  array<string, list<RequiredGoalItem>>  $duties
     * @return array<string, true>
     */
    private function visibleInboxesAmong(Actor $viewer, array $duties): array
    {
        $inboxIds = [];

        foreach ($duties as $owed) {
            foreach ($owed as $item) {
                $inboxIds[$item->inboxId] = true;
            }
        }

        if ($inboxIds === []) {
            return [];
        }

        $ids = array_map(strval(...), array_keys($inboxIds));
        $found = $this->inboxes->findMany(InboxFilters::visibleTo($viewer)->only($ids));

        return array_fill_keys($found->keys()->all(), true);
    }

    /**
     * The records that a duty stands for.
     *
     * @param  array<string, list<RequiredGoalItem>>  $duties
     * @return list<string>
     */
    private static function coveredBy(array $duties): array
    {
        $covered = [];

        foreach ($duties as $owed) {
            foreach ($owed as $item) {
                foreach ($item->record as $record) {
                    $covered[] = $record->toText();
                }
            }
        }

        return $covered;
    }

    /**
     * How many the holder does before the target: the duties the viewer sees, then the goals. A target a duty stands for
     * comes right after the duties before it.
     *
     * @param  GoalItem  $target
     * @param  list<RequiredGoalItem>  $owed
     * @param  array<string, true>  $visible
     * @param  list<GoalStanding>  $standings
     * @return int
     */
    private static function aheadOf(GoalItem $target, array $owed, array $visible, array $standings): int
    {
        $ahead = 0;

        foreach ($owed as $item) {
            foreach ($item->record as $record) {
                if ($record->equals($target->record)) {
                    return $ahead;
                }
            }

            $ahead += isset($visible[$item->inboxId]) ? 1 : 0;
        }

        return $ahead + array_sum(array_map(static fn (GoalStanding $standing): int => $standing->ahead, $standings));
    }

    /**
     * What the holder is at: the oldest duty, or else the most pressing of the goals each kind has it at. One the viewer
     * may not see gives none, never the next one.
     *
     * @param  list<RequiredGoalItem>  $owed
     * @param  array<string, true>  $visible
     * @param  list<GoalStanding>  $standings
     * @return Option<GoalWork>
     */
    private function currentOf(array $owed, array $visible, array $standings): Option
    {
        foreach ($owed as $item) {
            if (! isset($visible[$item->inboxId])) {
                return new None();
            }

            return $this->workOfDuty($item);
        }

        $lead = new None();

        foreach ($standings as $standing) {
            foreach ($standing->current as $current) {
                if ($lead->filter(static fn (GoalCurrent $other): bool => $other->comesBefore($current))->isEmpty()) {
                    $lead = new Some($current);
                }
            }
        }

        return $lead->flatMap(self::workOf(...));
    }

    /**
     * The words for the duty.
     *
     * @param  RequiredGoalItem  $item
     * @return Option<GoalWork>
     */
    private function workOfDuty(RequiredGoalItem $item): Option
    {
        foreach ($this->writer->subjectsOf([$item]) as $subject) {
            $doing = __("agents.goal_doing.{$item->action->value}", [
                'writer' => $subject->writer,
                'chat' => $subject->chat,
            ]);

            return new Some(new GoalWork($doing, RecordReference::to(Inbox::class, $item->inboxId)));
        }

        return new None();
    }

    /**
     * The words for the goal; none when the viewer may not see it.
     *
     * @param  GoalCurrent  $current
     * @return Option<GoalWork>
     */
    private static function workOf(GoalCurrent $current): Option
    {
        return $current->name->map(static fn (string $name): GoalWork => new GoalWork(
            __('agents.goal_doing.work', ['name' => $name]),
            $current->record,
        ));
    }
}
