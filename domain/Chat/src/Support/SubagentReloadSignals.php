<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Events\DriverRunEvent;
use Domain\Core\Agents\Contracts\SubagentWaitSource;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Inboxes\Events\MessageEvent;

/**
 * The events after which the chat reads a subagent's progress again: its agent, its run, its messages, and what it
 * waits for.
 */
final readonly class SubagentReloadSignals
{
    public function __construct(private Journal $journal) {}

    /**
     * Every event that can change what the chat shows of a subagent's progress.
     *
     * @return list<class-string<BusMessage>>
     */
    public function all(): array
    {
        $sources = $this->journal->extensions()->implementing(SubagentWaitSource::class)->make();
        $waits = array_map(static fn (SubagentWaitSource $source): array => $source->reloadSignals(), $sources);

        return [
            AgentEvent::class,
            AgentStartEvent::class,
            AgentWaitEvent::class,
            DriverRunEvent::class,
            MessageEvent::class,
            ...array_merge(...$waits),
        ];
    }
}
