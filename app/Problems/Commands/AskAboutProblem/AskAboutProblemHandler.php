<?php

declare(strict_types=1);

namespace App\Problems\Commands\AskAboutProblem;

use App\Agents\AgentStartOnMessage;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Events\Problems\ProblemHandoffAccepted;
use App\Models\Problems\Problem;
use App\Problems\Contracts\ProblemConversation;
use App\Problems\ProblemHelp;
use Generator;

/**
 * Opens the owner's pair conversation with the chosen agent, readies the agent and links the problem to it in one
 * transaction, so a refusal anywhere leaves no agent; the one problem message goes out once it commits. A retry of the
 * handoff, or a second tab acting on the same version, gets the conversation it already went to.
 */
final readonly class AskAboutProblemHandler implements CommandHandler
{
    public function __construct(
        private ProblemHelp $help,
        private ProblemConversation $conversation,
        private AgentStartOnMessage $start,
        private RequestKey $keys,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, string>
     */
    public function handle(AskAboutProblemCommand $command): Generator
    {
        $this->conversation->assertAvailable();
        $key = $this->keys->requireFor(AskAboutProblemCommand::class);
        $problem = Problem::findLockedById($command->problem->id);
        $handedTo = $problem->handoffInboxFor($key, $command->problem->version);

        if ($handedTo !== null) {
            return $this->conversation->authorizedUrl($handedTo);
        }

        $problem->assertCurrent($command->problem->version);
        $recipient = $this->help->recipient($command->recipient);
        $pair = $this->conversation->pairWith($recipient->actor);
        $this->start->prepare($recipient->actor->id, $recipient->expectedSessionId);

        $problem->handOff($recipient->actor, $pair->inboxId, $key);
        // A message numbers itself in a transaction of its own, so it goes out once this handoff commits.
        $text = $this->help->text($problem, $command->note);

        yield new AfterCommit(new ProblemHandoffAccepted($problem->id, $pair->inboxId, $text));

        return $pair->url;
    }
}
