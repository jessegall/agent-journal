<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\CurrentWalk;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Dto\RequiredStop;
use Domain\Core\Agents\Enums\RequiredAction;
use Domain\Core\Agents\States\Contracts\RequiredGoal;
use Domain\Core\Agents\States\GivenWorkState;
use Domain\Core\Agents\States\GoalDirectionState;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Override;

/**
 * Reads the required goals of an agent from the states that hold them: one for each message, the oldest first.
 */
final readonly class RequiredGoalList implements Contracts\RequiredGoals
{
    public function __construct(
        private KnownFrameReader $frames,
        private AgentHoldupReader $holdups,
        private CurrentWalk $walk,
        private InboxesApi $inboxes,
        private CoveredBriefReader $covered,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function of(string $actorId): array
    {
        return self::owed($this->read($actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ofEach(array $actorIds): array
    {
        return array_map(self::owed(...), $this->readEach($actorIds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withPausedOf(string $actorId): array
    {
        return $this->read($actorId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function atStop(string $actorId, HookCall $call): RequiredStop
    {
        $key = "required-at-stop:{$actorId}:".spl_object_id($call);

        return $this->walk->remember($key, fn (): RequiredStop => $this->readStop($actorId, $call));
    }

    /**
     * What the agent owes at this stop. Nothing may refuse a stop of a person, or one while the agent waits.
     */
    private function readStop(string $actorId, HookCall $call): RequiredStop
    {
        $held = $this->readEach([$actorId], new Some($call));
        $items = self::owed($held[$actorId]);

        if ($items === []) {
            return new RequiredStop();
        }

        $refusedStops = 0;
        $dutyRefusals = 0;

        foreach ($this->frames->heldBy(GoalDirectionState::class, [$actorId]) as $direction) {
            $refusedStops = $direction->refusedStops;
            $dutyRefusals = $direction->dutyRefusals;
        }

        $isQuiet = $this->isQuietAt($actorId, $call);

        return new RequiredStop($items, $refusedStops, $isQuiet, $dutyRefusals);
    }

    /**
     * Whether nothing may refuse the stop: a person stops the agent, or it waits.
     */
    private function isQuietAt(string $actorId, HookCall $call): bool
    {
        return ! $call->canHoldStop || $this->holdups->waitingAmong([$actorId]) !== [];
    }

    /**
     * One duty for each message, in the order the messages were written.
     *
     * @param  string  $actorId
     * @return list<RequiredGoalItem>
     */
    private function read(string $actorId): array
    {
        return $this->walk->remember(
            "required-goals:{$actorId}",
            fn (): array => $this->readEach([$actorId])[$actorId],
        );
    }

    /**
     * The duties of each of the actors, looked up for all of them at once.
     *
     * @param  list<string>  $actorIds
     * @param  Option<HookCall>  $stop
     * @return array<string, list<RequiredGoalItem>>
     */
    private function readEach(array $actorIds, Option $stop = new None()): array
    {
        $found = array_fill_keys($actorIds, []);

        foreach ($this->frames->statesLikeEach($actorIds, RequiredGoal::class) as $actorId => $states) {
            $found[$actorId] = self::dutiesOf($states, $stop);
        }

        $there = $this->stillThere(array_merge([], ...array_values($found)));
        $kept = array_fill_keys(array_map(static fn (RequiredGoalItem $item): string => $item->messageId, $there), true);
        $duties = [];

        foreach ($found as $actorId => $items) {
            $present = array_values(array_filter(
                $items,
                static fn (RequiredGoalItem $item): bool => isset($kept[$item->messageId]),
            ));

            $duties[$actorId] = $this->aboutRecords((string) $actorId, $present);
        }

        return $duties;
    }

    /**
     * The duties the states hold, one for each message.
     *
     * @param  list<ActorState>  $states
     * @param  Option<HookCall>  $stop
     * @return list<RequiredGoalItem>
     */
    private static function dutiesOf(array $states, Option $stop = new None()): array
    {
        $items = [];

        foreach (self::givenWorkFirst($states) as $state) {
            foreach ($state->requiredGoals($stop) as $item) {
                $place = "{$item->messageId}:{$item->inboxId}";

                $items[$place] = isset($items[$place]) ? self::joined($items[$place], $item) : $item;
            }
        }

        ksort($items);

        return array_values($items);
    }

    /**
     * The duties with the record each brief is about; only a report is owed on a brief.
     *
     * @param  string  $actorId
     * @param  list<RequiredGoalItem>  $items
     * @return list<RequiredGoalItem>
     */
    private function aboutRecords(string $actorId, array $items): array
    {
        $hasBrief = array_any(
            $items,
            static fn (RequiredGoalItem $item): bool => $item->action->is(RequiredAction::Report),
        );

        if (! $hasBrief) {
            return $items;
        }

        $briefs = $this->covered->of($actorId);

        return array_map(
            static fn (RequiredGoalItem $item): RequiredGoalItem => isset($briefs[$item->messageId])
                ? $item->covering($briefs[$item->messageId])
                : $item,
            $items,
        );
    }

    /**
     * Those duties whose work is not paused.
     *
     * @param  list<RequiredGoalItem>  $items
     * @return list<RequiredGoalItem>
     */
    private static function owed(array $items): array
    {
        return collect($items)
            ->reject(static fn (RequiredGoalItem $item): bool => $item->isPaused)
            ->values()
            ->all();
    }

    /**
     * Those duties whose message is still there, read all at once.
     *
     * @param  list<RequiredGoalItem>  $items
     * @return list<RequiredGoalItem>
     */
    private function stillThere(array $items): array
    {
        if ($items === []) {
            return [];
        }

        $messageIds = array_map(static fn (RequiredGoalItem $item): string => $item->messageId, $items);
        $found = $this->inboxes->findMessages(MessageFilters::all()->only($messageIds), new MessageHeaders());

        return array_values(array_filter(
            $items,
            static fn (RequiredGoalItem $item): bool => $found->has($item->messageId),
        ));
    }

    /**
     * The states that hold required goals, those of given work first, as a brief and its answer are one duty that the
     * work governs.
     *
     * @param  list<ActorState>  $states
     * @return list<RequiredGoal>
     */
    private static function givenWorkFirst(array $states): array
    {
        $work = [];
        $others = [];

        foreach ($states as $state) {
            if ($state instanceof GivenWorkState) {
                $work[] = $state;
            } elseif ($state instanceof RequiredGoal) {
                $others[] = $state;
            }
        }

        return [...$work, ...$others];
    }

    /**
     * Whether the duty still has the message to be read.
     */
    private static function isToRead(RequiredGoalItem $item): bool
    {
        return $item->action->is(RequiredAction::Read) || $item->action->is(RequiredAction::ReadAndAnswer);
    }

    /**
     * Two duties about one message as one: given work stands, and a report to read that asks an answer is both.
     */
    private static function joined(RequiredGoalItem $held, RequiredGoalItem $other): RequiredGoalItem
    {
        $held = $held->readingAs($other);

        if ($held->action->is(RequiredAction::Report) || $held->action->is($other->action)) {
            return $held;
        }

        if (self::isToRead($held) || self::isToRead($other)) {
            return $held->asking(RequiredAction::ReadAndAnswer);
        }

        return $held;
    }
}
