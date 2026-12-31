<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Http\Request;

/**
 * Records that a waiter reports a low priority of its agent, and decides whether the program of that agent may end. No
 * program can be put forward while it runs, and one that is started again has the ordinary priority.
 */
final readonly class LowPriorityRecorder
{
    /**
     * What the waiter sends for an agent without a window that rests, with nothing of it running.
     */
    private const string RESTS = 'rests';

    public function __construct(private LowPriorityAgents $agents, private WaiterRunReader $runs) {}

    /**
     * Records the report in the request; most requests hold none.
     */
    public function record(DriverRunContract $run, Request $request): void
    {
        if (WaiterHeader::LowPriority->in($request)->isDefined()) {
            $this->agents->record($run->actorId);
        }
    }

    /**
     * Whether the program may end now: its agent rests and its next message starts it again in the same session.
     */
    public function mayEnd(DriverRunContract $run, Request $request): bool
    {
        $rests = WaiterHeader::LowPriority->in($request)
            ->filter(static fn (string $state): bool => $state === self::RESTS)
            ->isDefined();

        return $rests
            && ! $this->runs->read($run->id)->isWorkingOnTurn()
            && $this->startsAgain($run->actorId);
    }

    /**
     * Whether work for the agent starts it again once its program ended.
     */
    private function startsAgain(string $actorId): bool
    {
        return TerminalChat::query()->forAgent($actorId)->option()
            ->filter(static fn (TerminalChat $chat): bool => $chat->startsAgainOnceEnded())
            ->isDefined();
    }
}
