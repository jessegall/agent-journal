<?php

declare(strict_types=1);

namespace App\Agents\Commands\RetryFirstMessage;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Agents\FirstMessageRetried;
use App\Models\Agents\FirstMessageDelivery;
use Generator;

/**
 * Takes the delivery's one retry and sends the message after commit, as a message numbers itself in a transaction of
 * its own.
 */
final readonly class RetryFirstMessageHandler implements CommandHandler
{
    public function handle(RetryFirstMessageCommand $command): Generator
    {
        $delivery = FirstMessageDelivery::findLockedForAgent($command->agentId);
        $delivery->takeRetry();

        yield new AfterCommit(new FirstMessageRetried($delivery->agent_id, $delivery->inbox_id, $delivery->body));
    }
}
