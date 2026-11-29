<?php

declare(strict_types=1);

namespace App\Agents\Commands\CreateMainAgent;

use App\Agents\Commands\CreateAgent\CreateAgentCommand;
use App\Agents\Commands\StartProfileMain\StartProfileMainCommand;
use App\Agents\Contracts\MainAgentConversations;
use App\Agents\Values\NewConversationStart;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandFacts;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Events\Agents\NewConversationOpened;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentStartChoice;
use App\Support\ActorReference;
use App\Values\ModelSelection;
use App\Values\ProfileBase;
use App\Values\ProfileKey;
use Illuminate\Support\Str;

/**
 * Creates the agent on the main-agent profile through Core's CreateAgentCommand, named Agent and the next number, and
 * keeps the chosen driver, model and account for its first start; a new conversation from the dialog is then opened under its
 * title, its agent started and the first message sent, all inside this one command.
 */
final readonly class CreateMainAgentHandler implements CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private MainAgentConversations $conversations,
        private RequestKey $keys,
        private CommandFacts $facts,
    ) {}

    public function handle(CreateMainAgentCommand $command): ActorReference
    {
        $number = Agent::query()->count() + 1;
        $name = "Agent {$number}";

        $actor = $this->commands->run(
            new CreateAgentCommand($name, ProfileBase::mainAgent()->key, $command->projectId),
        );

        AgentStartChoice::create($actor->id, $command->driver, $command->model, $command->account);

        if ($command->conversation !== null) {
            $this->startConversation($command, $command->conversation, $actor, $name);
        }

        return $actor;
    }

    private function startConversation(
        CreateMainAgentCommand $command,
        NewConversationStart $conversation,
        ActorReference $actor,
        string $name,
    ): void {
        $inboxId = $this->conversations->open($actor, $conversation->title ?? $name);

        $this->keys->forPart('start', fn () => $this->commands->run(new StartProfileMainCommand(
            strtolower((string) Str::ulid()),
            $actor->id,
            ProfileKey::from(ProfileBase::mainAgent()->key),
            ModelSelection::fromInput($command->model),
            $command->driver,
            chosenAccount: $command->account,
            effort: $conversation->effort,
        )));

        // A message numbers itself in a transaction of its own, so the first one goes out once the new conversation commits.
        if ($conversation->firstMessage !== null) {
            $this->facts->publishAfterCommit(new NewConversationOpened($actor->id, $inboxId, $conversation->firstMessage));
        }
    }
}
