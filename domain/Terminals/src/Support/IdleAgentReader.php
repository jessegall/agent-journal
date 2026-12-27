<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Shell\Contracts\ProcessReader;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Collection;

/**
 * Reads which agents rest: their turn ended a while ago, and nothing of them or of their child agents runs or waits in
 * the line. Nobody uses then what they started in containers.
 */
final readonly class IdleAgentReader
{
    /**
     * The minutes after its turn in which an agent may still need its containers.
     */
    public const int REST_MINUTES = 5;

    public function __construct(private ProcessReader $processes, private DriverRunStore $runs) {}

    /**
     * The chat of each run whose agent rests, in this run or in a later one, by the id of the run.
     *
     * @param  list<string>  $runIds
     * @return Collection<string, TerminalChat>
     */
    public function idleAmong(array $runIds): Collection
    {
        $actorIds = $this->runs->findManyById($runIds)
            ->map(static fn (DriverRunContract $run): string => $run->actorId);

        $chats = TerminalChat::query()
            ->forAgents(array_values($actorIds->unique()->all()))
            ->get()
            ->filter($this->isIdle(?, self::REST_MINUTES))
            ->keyBy('agent_actor_id');

        // As a closure of its own, as has() takes the key a filter also passes for a second one to look for.
        return $actorIds->filter($chats->has(?))
            ->map(static fn (string $actorId): TerminalChat => $chats[$actorId]);
    }

    /**
     * Whether the agent of the chat rests for the minutes. A child agent at work may use the containers of its parent.
     */
    public function isIdle(TerminalChat $chat, int $minutes): bool
    {
        $run = $chat->driverRun;

        $isAtWork = $run->isActive()
            && ($run->turn()->isOpen() || $run->hasNativeAtWork() || $run->turn()->hasTaskAtWork());

        if ($isAtWork || $run->lastActiveAt()->isAfter(now()->subMinutes($minutes))) {
            return false;
        }

        if ($this->processes->runningInBackgroundOf($chat->agent_actor_id) !== []) {
            return false;
        }

        return TerminalChat::query()
            ->ofChildrenOf($chat->agent_actor_id)
            ->connected()
            ->get()
            ->every($this->isIdle(?, $minutes));
    }
}
