<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\WalkedCall;
use App\Models\Agents\PendingAgentMessage;
use App\States\Values\ContextReceipt;

/**
 * Hands the agent the messages that waited for it, oldest first, before the answer's own reminders, each line with a
 * receipt: a message stops waiting only once the saved reply held all its lines, so a line left out comes again.
 */
final readonly class HandOverWaitingMessages implements Pipe
{
    public function handle(WalkedCall $walked): WalkedCall
    {
        $lines = [];
        $receipts = [];

        foreach (PendingAgentMessage::findLockedWaitingFor($walked->agent()) as $message) {
            foreach ($message->lines as $line) {
                $lines[] = $line;
                $receipts[] = new ContextReceipt($line, $message->receipt_key);
            }
        }

        return $walked->answeredBy($walked->answer->withRemindersFirst($lines, $receipts));
    }
}
