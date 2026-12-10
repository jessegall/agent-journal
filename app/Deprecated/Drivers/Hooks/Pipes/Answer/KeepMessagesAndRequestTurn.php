<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipes\Answer;

use App\Agents\Commands\KeepAgentMessages\KeepAgentMessagesCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Drivers\Hooks\CallStages\WalkedCall;
use App\Deprecated\Drivers\Hooks\Pipelines\ReplyHookPipeline;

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
