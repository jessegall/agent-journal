<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use Domain\Core\Agents\Contracts\SubagentWaitSource;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Inboxes\Events\MessageEvent;

/**
 * The events after which the chat reads a subagent's progress again: its agent, its run, its messages, and what it
 * waits for, and for a list that also shows the tool it uses, each of its steps.
 */
final readonly class SubagentReloadSignals
{
    public function __construct(private Journal $journal) {}

    /**
     * The events that change how a subagent stands: that it starts, works, waits or is done.
     *
     * @return list<class-string<BusMessage>>
     */
    public function ofStatus(): array
    {
        $sources = $this->journal->extensions()->implementing(SubagentWaitSource::class)->make();
        $waits = array_map(static fn (SubagentWaitSource $source): array => $source->reloadSignals(), $sources);

        return [
            AgentEvent::class,
            AgentStartEvent::class,
            AgentWaitEvent::class,
            DriverRunShownEvent::class,
            MessageEvent::class,
            ...array_merge(...$waits),
        ];
    }

    /**
     * The events that change how a subagent stands or which tool it uses, which each step of a run does.
     *
     * @return list<class-string<BusMessage>>
     */
    public function ofSteps(): array
    {
        return [...$this->ofStatus(), DriverRunEvent::class];
    }
}
