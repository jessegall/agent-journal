<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Events\AgentWorkArrived;
use Domain\Core\Agents\Jobs\Concerns\ReadsOlderNotices;
use Domain\Core\Agents\Support\ProcessEndNews;
use Domain\Core\Agents\Turns\ExpectedStartReader;
use Domain\Core\Agents\Turns\NoticeHandover;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Events;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Takes a notice to an agent on the ordinary queue, whose worker does them one after another, so a program of its own
 * starts only for an agent that needs a turn.
 */
#[Tries(1)]
final readonly class DeliverNotice implements BusMessage, ShouldQueue
{
    use ReadsOlderNotices;

    /**
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $notice
     * @param  list<string>  $writerIds  who wrote the news; empty for the journal's own
     * @param  Option<string>  $source  what the notice is about, for one that is held until the agent is shown it
     */
    public function __construct(
        public string $actorId,
        public string $inboxId,
        public string $notice,
        public array $writerIds = [],
        public Option $source = new None(),
    ) {}

    /**
     * Shows the start the news brings, and hands the notice over or puts the agent's turn on it in line. One with a source
     * is held until then, so the agent may be shown it sooner; nothing when the agent knows it already.
     */
    public function handle(
        NoticeHandover $handover,
        Dispatcher $jobs,
        ExpectedStartReader $starts,
        CommandBus $commands,
        ProcessEndNews $ends,
        Events\Dispatcher $events,
    ): void {
        if ($this->source->filter($ends->isShown($this->actorId, ?))->isDefined()) {
            return;
        }

        foreach ($starts->newsStartOf($this->actorId, $this->inboxId) as $start) {
            $commands->dispatch(new RecordAgentStartCommand($this->actorId, $this->inboxId, $start));
        }

        $notice = TextNotice::of($this->actorId, $this->inboxId, $this->notice, $this->writerIds, $this->source);

        if ($handover->handOver($notice)) {
            return;
        }

        if ($this->source->isDefined()) {
            $events->dispatch(AgentWorkArrived::ofNotice($notice));
        }

        $jobs->dispatch(
            new ReplyToNotice($this->actorId, $this->inboxId, $this->notice, $this->writerIds, $this->source),
        );
    }
}
