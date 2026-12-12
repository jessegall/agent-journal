<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\InboxTurnRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;
use PhpOption\None;

/**
 * Starts a new turn for an agent whose awaited command ended, in the inbox it worked in when it began to wait.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1)]
final readonly class ReplyToFinishedWait implements BusMessage, ShouldQueue
{
    public function __construct(public string $actorId, public string $inboxId, public string $notice) {}

    /**
     * Runs the agent's turn on the notice and writes its reply in the inbox.
     */
    public function handle(InboxTurnRunner $runner, TurnQueue $turns): void
    {
        $repliedMessageId = None::create();

        $turns->run(
            $this->actorId,
            $this,
            fn () => $runner->run($this->actorId, $this->inboxId, $this->notice, $repliedMessageId),
        );
    }
}
