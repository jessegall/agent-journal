<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Agents\Models\PendingAgentMessage;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\WalkedCall;
use App\Resolvers\Agents\PendingAgentMessageResolver;
use App\States\Dtos\ContextReceipt;
use App\Support\Resolver\Attributes\Lock;

/**
 * Hands the agent the messages that waited for it, oldest first, before the answer's own reminders, each line with a
 * receipt: a message stops waiting only once the saved reply held all its lines, so a line left out comes again.
 */
final readonly class HandOverWaitingMessage implements Pipe
{
    /**
     * @param  PendingAgentMessageResolver<PendingAgentMessage>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private PendingAgentMessageResolver $message,

    ) {}

    public function handle(WalkedCall $walked): WalkedCall
    {
        $lines = [];
        $receipts = [];

        foreach ($this->message->waitingFor($walked->agent())->locked()->resolve() as $message) {
            foreach ($message->lines as $line) {
                $lines[] = $line;
                $receipts[] = new ContextReceipt($line, $message->receipt_key);
            }
        }

        return $walked->repliedBy($walked->reply->withRemindersFirst($lines, $receipts));
    }
}
