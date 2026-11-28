<?php

declare(strict_types=1);

namespace App\Problems\Commands\AskAboutProblem;

use App\Agents\AgentStartOnMessage;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Models\Problems\Problem;
use App\Problems\Contracts\ProblemConversation;
use App\Problems\ProblemHelp;

/**
 * Opens the owner's pair chat with the chosen agent, readies the agent and sends the one problem message, then links
 * the problem to that chat, all in one transaction: a refusal anywhere leaves no agent and no message, and a retry
 * of the handoff, or a second tab acting on the same version, gets the chat it already went to.
 */
final readonly class AskAboutProblemHandler implements CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private ProblemHelp $help,
        private ProblemConversation $conversation,
        private AgentStartOnMessage $start,
        private RequestKey $keys,
    ) {}

    public function handle(AskAboutProblemCommand $command): string
    {
        $this->conversation->assertAvailable();
        $key = $this->keys->requireFor(AskAboutProblemCommand::class);
        $problem = Problem::lock($command->problem->id);
        $handedTo = $problem->handoffInboxFor($key, $command->problem->version);

        if ($handedTo !== null) {
            return $this->conversation->authorizedUrl($handedTo);
        }

        $problem->assertCurrent($command->problem->version);
        $recipient = $this->help->recipient($command->recipient);
        $chat = $this->conversation->pairWith($recipient->actor);
        $this->start->prepare($recipient->actor->id, $recipient->expectedSessionId);

        $text = $this->help->text($problem, $command->note);
        $message = $this->commands->run(new SendMessageCommand($chat->inboxId, $text));
        $problem->handOff($recipient->actor, $chat->inboxId, $message, $key);

        return $chat->url;
    }
}
