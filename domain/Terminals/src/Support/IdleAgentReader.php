<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads which agents rest: their turn ended a while ago, and nothing of them or of their child agents runs or waits in
 * the line. Nobody uses then what they started in containers.
 */
#[Scoped]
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
            ->forAgents($actorIds->unique()->values()->all())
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
        if ($this->isActive($chat, $minutes) || $this->processes->runningInBackgroundOf($chat->agent_actor_id) !== []) {
            return false;
        }

        return $this->connectedChildrenOf($chat)->every($this->isIdle(?, $minutes));
    }

    /**
     * Whether the agent of the chat works or did so in the last minutes.
     */
    private function isActive(TerminalChat $chat, int $minutes): bool
    {
        return $this->isAtWork($chat) || $chat->driverRun->lastActiveAt()->isAfter(now()->subMinutes($minutes));
    }

    /**
     * Whether the agent of the chat stands between two of its turns, so its terminal may start again: no turn runs, no
     * native agent works inside its driver, and the driver runs nothing that only it can hold, such as a command in the
     * background. What runs below the terminal ends with it, so no child agent is at work there and no process runs but
     * one that only watches or stays on, which the agent starts again.
     */
    public function isBetweenTurns(TerminalChat $chat): bool
    {
        if ($this->isInTurn($chat) || $chat->driverRun->hasTaskLostWithDriver()) {
            return false;
        }

        return ! $this->hasProcessWithEnd($chat) && ! $this->connectedChildrenOf($chat)->contains($this->isAtWork(...));
    }

    /**
     * Whether a process of the agent of the chat runs or waits that ends by itself, such as a test or a build.
     */
    private function hasProcessWithEnd(TerminalChat $chat): bool
    {
        return array_any(
            $this->processes->runningInBackgroundOf($chat->agent_actor_id),
            static fn (ProcessResource $process): bool => $process->type->mayWriteFiles(),
        );
    }

    /**
     * Whether a turn of the agent of the chat runs or a native agent works.
     */
    private function isInTurn(TerminalChat $chat): bool
    {
        $run = $chat->driverRun;

        return $run->isActive() && ($run->turn()->isOpen() || $run->hasNativeAtWork());
    }

    /**
     * Whether a turn of the agent runs, a native agent works, or the driver started something beside its turns.
     */
    private function isAtWork(TerminalChat $chat): bool
    {
        return $this->isInTurn($chat) || $chat->driverRun->hasTaskAtWork();
    }

    /**
     * The connected chats of the child agents of the agent of the chat.
     *
     * @param  TerminalChat  $chat
     * @return Collection<int, TerminalChat>
     */
    private function connectedChildrenOf(TerminalChat $chat): Collection
    {
        return TerminalChat::query()
            ->ofChildrenOf($chat->agent_actor_id)
            ->connected()
            ->get();
    }
}
