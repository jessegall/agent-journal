<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\WalkedCall;
use App\Resolvers\Agents\AgentResolver;
use App\States\Dtos\ContextReceipt;

/**
 * Hands the agent the messages that waited for it, oldest first, before the answer's own reminders, each line with a
 * receipt: a message stops waiting only once the saved reply held all its lines, so a line left out comes again.
 *
 * @deprecated
 */
final readonly class HandOverWaitingMessage implements Pipe
{
    public function handle(WalkedCall $walked): WalkedCall
    {
        $agentId = $walked->agent()->id;
        $messages = AgentResolver::one($agentId)->resolve()->locked_waiting_messages;
        $lines = [];
        $receipts = [];

        foreach ($messages as $message) {
            foreach ($message->lines as $line) {
                $lines[] = $line;
                $receipts[] = new ContextReceipt($line, $message->receipt_key);
            }
        }

        return $walked->repliedBy($walked->reply->withRemindersFirst($lines, $receipts));
    }
}
