<?php

declare(strict_types=1);

namespace App\Agents\Commands\CreateMainAgent;

use App\Agents\Commands\CreateAgent\CreateAgentCommand;
use App\Agents\Commands\StartProfileMain\StartProfileMainCommand;
use App\Agents\Contracts\MainAgentConversations;
use App\Agents\Values\NewConversationStart;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Events\Agents\NewConversationOpened;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentStartChoice;
use App\Support\ActorReference;
use App\Values\ModelSelection;
use App\Values\ProfileBase;
use App\Values\ProfileKey;
use Generator;
use Illuminate\Support\Str;

/**
 * Creates the agent on the main-agent profile through Core's CreateAgentCommand, named Agent and the next number, and
 * keeps the chosen driver, model and account for its first start; a new conversation from the dialog then opens under
 * its title, its agent starts and the first message goes out, all inside this one command.
 */
final readonly class CreateMainAgentHandler implements CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private MainAgentConversations $conversations,
        private RequestKey $keys,
    ) {}

    /**
     * @return Generator<int, CreateAgentCommand|AfterCommit, mixed, ActorReference>
     */
    public function handle(CreateMainAgentCommand $command): Generator
    {
        $number = Agent::query()->count() + 1;
        $name = "Agent {$number}";

        $actor = yield new CreateAgentCommand(
            $name,
            ProfileBase::mainAgent()->key,
            $command->workspace->projectId,
            $command->workspace,
        );

        AgentStartChoice::create($actor->id, $command->driver, $command->model, $command->account);

        if ($command->conversation !== null) {
            yield from $this->startConversation($command, $command->conversation, $actor, $name);
        }

        return $actor;
    }

    private function startConversation(
        CreateMainAgentCommand $command,
        NewConversationStart $conversation,
        ActorReference $actor,
        string $name,
    ): Generator {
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

        // A message numbers itself in a transaction of its own, so the first one goes out after the commit.
        if ($conversation->firstMessage !== null) {
            yield new AfterCommit(new NewConversationOpened($actor->id, $inboxId, $conversation->firstMessage));
        }
    }
}
