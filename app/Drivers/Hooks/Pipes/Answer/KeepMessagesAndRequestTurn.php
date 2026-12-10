<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipes\Answer;

use App\Agents\Commands\KeepAgentMessages\KeepAgentMessagesCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Contracts\Pipe;
use App\Drivers\Hooks\CallStages\WalkedCall;
use App\Drivers\Hooks\Pipelines\ReplyHookPipeline;

/**
 * Keeps the messages of an answer that leaves its agent idle for the agent's next turn, and asks the agent for a turn for them.
 *
 * @deprecated
 */
final readonly class KeepMessagesAndRequestTurn implements Pipe
{
    public function __construct(private JournalCommandDispatcher $commands) {}

    public function handle(WalkedCall $walked): WalkedCall
    {
        $agent = $walked->agent();
        $origin = $walked->messagesOrigin();
        $messages = $walked->reply->messages;

        $this->commands->run(ReplyHookPipeline::WORK, new KeepAgentMessagesCommand($agent, $origin, $messages));

        return $walked;
    }
}
