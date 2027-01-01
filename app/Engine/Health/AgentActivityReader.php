<?php

declare(strict_types=1);

namespace App\Engine\Health;

use App\Engine\Domains\ModelQuery;
use App\Engine\Health\Dto\AgentStarts;
use App\Engine\Health\Models\AgentActivity;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Reads how many commands each agent started in the last whole minute, on the machines a user may see.
 */
final readonly class AgentActivityReader
{
    /**
     * How long after what was collected last a number still stands, in intervals of ten seconds.
     */
    private const int KNOWN_INTERVALS_LIMIT = 12;

    public function __construct(private CommandStartCounter $counter) {}

    /**
     * The agents on the machines of the user, and for an owner of the journal those on its own machine too, the busiest
     * first.
     *
     * @param  string  $userId
     * @return list<AgentStarts>
     */
    public function ofUser(string $userId): array
    {
        $rows = User::ownsJournal($userId)
            ? AgentActivity::query()->forUserOrJournal($userId)
            : AgentActivity::query()->forUser($userId);

        return $this->read($rows);
    }

    /**
     * The agents on one connected machine of the user, the busiest first.
     *
     * @param  string  $machineId
     * @param  string  $userId
     * @return list<AgentStarts>
     */
    public function ofMachine(string $machineId, string $userId): array
    {
        return $this->read(AgentActivity::query()->forUser($userId)->onMachine($machineId));
    }

    /**
     * One number for each agent of the rows; an agent on several machines counts them together.
     *
     * @param  ModelQuery<AgentActivity>  $query
     * @return list<AgentStarts>
     */
    private function read(ModelQuery $query): array
    {
        $rows = $query->recent()->limit(AgentActivity::ROWS_LIMIT)->get();
        $minute = $this->knownMinute();
        $numbers = [];

        foreach ($rows as $row) {
            $numbers[$row->actor_id] ??= 0;

            foreach ($minute as $known) {
                $numbers[$row->actor_id] += $row->startsIn($known);
            }
        }

        arsort($numbers);

        $starts = [];

        foreach ($numbers as $actorId => $number) {
            $starts[] = new AgentStarts((string) $actorId, $minute->map(static fn (): int => $number));
        }

        return $starts;
    }

    /**
     * The last whole minute that was collected; none when nothing was collected lately.
     *
     * @return Option<int>
     */
    private function knownMinute(): Option
    {
        $now = intdiv(CarbonImmutable::now()->getTimestamp(), CommandStartCounter::INTERVAL_SECONDS);

        foreach ($this->counter->collectedUntil() as $until) {
            if ($until >= $now - self::KNOWN_INTERVALS_LIMIT) {
                return new Some(AgentActivity::minuteBefore($until));
            }
        }

        return new None();
    }
}
