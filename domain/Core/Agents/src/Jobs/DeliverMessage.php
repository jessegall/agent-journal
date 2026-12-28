<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\Turns\MessageHandover;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Brings a message to its agent: at once to one that runs in a place of its own, and else with a turn.
 */
final readonly class DeliverMessage implements Job, ShouldQueue
{
    public function __construct(public ReplyToMessage $reply) {}

    /**
     * Hands the message over, or puts the agent's turn on it in line.
     */
    public function handle(MessageHandover $handover, Dispatcher $jobs): void
    {
        if (! $handover->handOver($this->reply)) {
            $jobs->dispatch($this->reply);
        }
    }
}
