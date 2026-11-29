<?php

declare(strict_types=1);

namespace App\Agents\Commands\RetryFirstMessage;

use App\Bus\Contracts\CommandFacts;
use App\Bus\Contracts\CommandHandler;
use App\Events\Agents\FirstMessageRetried;
use App\Models\Agents\FirstMessageDelivery;

/**
 * Takes the delivery's one retry and sends the message after commit, as a message numbers itself in a transaction of
 * its own.
 */
final readonly class RetryFirstMessageHandler implements CommandHandler
{
    public function __construct(private CommandFacts $facts) {}

    public function handle(RetryFirstMessageCommand $command): void
    {
        $delivery = FirstMessageDelivery::findLockedForAgent($command->agentId);
        $delivery->takeRetry();

        $this->facts->publishAfterCommit(
            new FirstMessageRetried($delivery->agent_id, $delivery->inbox_id, $delivery->body),
        );
    }
}
