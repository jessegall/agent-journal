<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\Uid\Ulid;

/**
 * Reads which commands are over for the journal, so what still runs of them on a machine was left behind: the tool call
 * or the process they belong to ended, or the agent that ran them did.
 */
final readonly class EndedCommandReader
{
    /**
     * The seconds a command has to end by itself, and its end to arrive, before what runs of it counts as left behind.
     */
    private const int SETTLE_SECONDS = 60;

    /**
     * The hours after which a command the journal does not know counts as one without an owner.
     */
    private const int UNOWNED_HOURS = 1;

    public function __construct(private ShellSegmentReader $segments) {}

    /**
     * Those of the commands that are over. One the journal does not know is never among them.
     *
     * @param  list<string>  $commandIds
     * @return list<string>
     */
    public function endedAmong(array $commandIds): array
    {
        if ($commandIds === []) {
            return [];
        }

        $before = now()->subSeconds(self::SETTLE_SECONDS);
        $calls = $this->callsOf($commandIds);
        $callIds = array_values(array_unique($calls));

        $processes = Process::query()->ofToolCalls($callIds);
        $followed = self::idsIn($processes->clone()->pluck('tool_call_id'));
        $ended = self::idsIn($processes->ended()->where('updated_at', '<=', $before)->pluck('tool_call_id'));

        $requests = DriverRunHookCall::queryUnder(DriverRun::query())->whereKey(array_diff($callIds, $followed));
        $kept = self::idsIn($requests->clone()->pluck('id'));
        $over = self::idsIn($requests->overBy($before)->pluck('id'));

        $endedCalls = array_filter(
            $calls,
            self::isEnded(?, ?, [...$ended, ...$over], [...$followed, ...$kept], $before),
            ARRAY_FILTER_USE_BOTH,
        );

        return array_map(strval(...), array_keys($endedCalls));
    }

    /**
     * The ids a query gave, as a list of texts.
     *
     * @param  Collection<array-key, mixed>  $ids
     * @return list<string>
     */
    private static function idsIn(Collection $ids): array
    {
        return $ids->map(strval(...))->values()->all();
    }

    /**
     * Whether the command of the call ended: its call did, or nothing keeps it and it is forgotten.
     *
     * @param  string  $callId
     * @param  string  $commandId
     * @param  list<string>  $endedIds
     * @param  list<string>  $keptIds
     * @param  Carbon  $before
     * @return bool
     */
    private static function isEnded(
        string $callId,
        string $commandId,
        array $endedIds,
        array $keptIds,
        Carbon $before,
    ): bool {
        if (in_array($callId, $endedIds, true)) {
            return true;
        }

        return ! in_array($callId, $keptIds, true) && self::isForgotten($callId, $commandId, $before);
    }

    /**
     * Whether the command started before the time and the journal keeps nothing of it.
     */
    private function isOldAndUnkept(string $commandId, Carbon $before): bool
    {
        return $this->segments->segment($commandId)->isEmpty()
            && Ulid::fromString($commandId)->getDateTime() <= $before;
    }

    /**
     * Those of the commands the journal does not know, long after they started: what runs of them has no owner here.
     *
     * @param  list<string>  $commandIds
     * @return list<string>
     */
    public function unownedAmong(array $commandIds): array
    {
        $before = now()->subHours(self::UNOWNED_HOURS);

        $unkept = array_values(array_filter($commandIds, $this->isOldAndUnkept(?, $before)));

        if ($unkept === []) {
            return [];
        }

        return array_values(array_diff($unkept, Process::query()->whereKey($unkept)->pluck('id')->all()));
    }

    /**
     * The tool call or process each command belongs to, by the id of the command. One that is not kept as a segment may
     * be a process itself.
     *
     * @param  list<string>  $commandIds
     * @return array<string, string>
     */
    private function callsOf(array $commandIds): array
    {
        $calls = [];

        foreach ($commandIds as $commandId) {
            $calls[$commandId] = $this->segments->segment($commandId)
                ->map(static fn (ShellSegmentTime $segment): string => $segment->callId)
                ->getOrElse($commandId);
        }

        return $calls;
    }

    /**
     * Whether the tool call of the command is no longer kept, as the journal is done with it. A command that is its own
     * call may start native agents, which the journal follows elsewhere.
     */
    private static function isForgotten(string $callId, string $commandId, Carbon $before): bool
    {
        return $callId !== $commandId && Ulid::fromString($commandId)->getDateTime() <= $before;
    }
}
