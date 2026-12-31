<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Turns\NoticeHandover;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Takes a notice to an agent on the ordinary queue, whose worker does them one after another, so a program of its own
 * starts only for an agent that needs a turn.
 */
#[Tries(1)]
final readonly class DeliverNotice implements BusMessage, ShouldQueue
{
    /**
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $notice
     * @param  list<string>  $writerIds  who wrote the news; empty for the journal's own
     */
    public function __construct(
        public string $actorId,
        public string $inboxId,
        public string $notice,
        public array $writerIds = [],
    ) {}

    /**
     * Hands the notice over, or puts the agent's turn on it in line.
     */
    public function handle(NoticeHandover $handover, Dispatcher $jobs): void
    {
        $notice = TextNotice::of($this->actorId, $this->inboxId, $this->notice, $this->writerIds);

        if (! $handover->handOver($notice)) {
            $jobs->dispatch(new ReplyToNotice($this->actorId, $this->inboxId, $this->notice, $this->writerIds));
        }
    }
}
