<?php

declare(strict_types=1);

namespace App\Engine\Health\Commands\RecordAgentActivity;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\CollectedStarts;
use App\Engine\Health\Dto\CommandStartCount;
use App\Engine\Health\Events\AgentActivityRecorded;
use App\Engine\Health\Models\AgentActivity;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Generator;

#[Handles(RecordAgentActivityCommand::class)]
final readonly class RecordAgentActivityHandler extends CommandHandler
{
    public function __construct(private CommandStartCounter $counter, private ActorUserReader $users) {}

    /**
     * Writes the changed counts in one read and one write, and says which agents show another number now. Without a new
     * count it reads only when a new minute began while rows are shown.
     */
    public function handle(): Generator
    {
        $previous = $this->counter->collectedUntil();
        $collected = $this->counter->collect();
        $minute = AgentActivity::minuteBefore($collected->until);
        $before = $previous->map(AgentActivity::minuteBefore(...))->getOrElse($minute);

        if ($collected->counts === [] && ($minute === $before || ! $this->counter->hasShownRows())) {
            $this->counter->markCollected($collected->until);

            return;
        }

        $rows = $this->rowsByKey();
        $changed = $this->countInto($rows, $collected);

        if ($changed !== []) {
            AgentActivity::keepAll(array_values(array_intersect_key($rows, $changed)));

            $this->counter->keepShownRows();
        }

        $this->counter->markCollected($collected->until);

        $actorIds = [];

        foreach ($rows as $key => $row) {
            if (isset($changed[$key]) || $row->startsIn($before) !== $row->startsIn($minute)) {
                $actorIds[$row->actor_id] = true;
            }
        }

        if ($actorIds !== []) {
            yield AgentActivityRecorded::of($rows, array_keys($actorIds), $minute);
        }
    }

    /**
     * The rows that are shown now, by their agent and place.
     *
     * @return array<string, AgentActivity>
     */
    private function rowsByKey(): array
    {
        return AgentActivity::query()->recent()->limit(AgentActivity::ROWS_LIMIT)->get()
            ->keyBy(static fn (AgentActivity $row): string => self::keyOf($row->actor_id, $row->place()->word()))
            ->all();
    }

    /**
     * Puts each count into the row of its agent and place, new ones added, and gives the keys of those it changed.
     *
     * @param  array<string, AgentActivity>  $rows
     * @param  CollectedStarts  $collected
     * @return array<string, true>
     */
    private function countInto(array &$rows, CollectedStarts $collected): array
    {
        $owners = $this->ownersOfNew($rows, $collected->counts);
        $oldest = $collected->until - CommandStartCounter::INTERVALS_KEPT;
        $changed = [];

        foreach ($collected->counts as $count) {
            $key = self::keyOf($count->actorId, $count->place->word());

            $rows[$key] ??= AgentActivity::of($count->place, $count->actorId, $this->ownerOf($count, $owners));

            $rows[$key]->addCount($count, $oldest);

            $changed[$key] = true;
        }

        return $changed;
    }

    /**
     * The user behind each agent that has no row yet and runs elsewhere than on the journal's own machine, all at once.
     *
     * @param  array<string, AgentActivity>  $rows
     * @param  list<CommandStartCount>  $counts
     * @return array<string, string>
     */
    private function ownersOfNew(array $rows, array $counts): array
    {
        $actorIds = [];

        foreach ($counts as $count) {
            $isNew = ! isset($rows[self::keyOf($count->actorId, $count->place->word())]);

            if ($isNew && ! $count->place->isOnJournal) {
                $actorIds[$count->actorId] = true;
            }
        }

        return $this->users->userIdsOf(array_keys($actorIds));
    }

    /**
     * The owner of the machine the commands ran on; none for the journal's own.
     *
     * @param  CommandStartCount  $count
     * @param  array<string, string>  $owners
     * @return Option<string>
     */
    private function ownerOf(CommandStartCount $count, array $owners): Option
    {
        if ($count->place->isOnJournal) {
            return new None();
        }

        return new Some($owners[$count->actorId]);
    }

    /**
     * The key of the row of an agent in a place.
     *
     * @param  string  $actorId
     * @param  string  $place
     * @return string
     */
    private static function keyOf(string $actorId, string $place): string
    {
        return "{$actorId}.{$place}";
    }
}
