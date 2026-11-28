<?php

declare(strict_types=1);

namespace App\Agents\Commands\CreateMainAgent;

use App\Agents\Commands\CreateAgent\CreateAgentCommand;
use App\Agents\Commands\StartProfileMain\StartProfileMainCommand;
use App\Agents\Contracts\MainAgentChats;
use App\Agents\Values\NewChatStart;
use App\Events\Agents\NewChatOpened;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandFacts;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentStartChoice;
use App\Support\ActorReference;
use App\Values\ModelSelection;
use App\Values\ProfileBase;
use App\Values\ProfileKey;
use Illuminate\Support\Str;

/**
 * Creates the agent on the main-agent profile through Core's CreateAgentCommand, named Agent and the next number, and
 * keeps the chosen driver, model and account for its first start; a new chat from the dialog is then opened under its
 * title, its agent started and the first message sent, all inside this one command.
 */
final readonly class CreateMainAgentHandler implements CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private MainAgentChats $chats,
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

        if ($command->chat !== null) {
            $this->startChat($command, $command->chat, $actor, $name);
        }

        return $actor;
    }

    private function startChat(
        CreateMainAgentCommand $command,
        NewChatStart $chat,
        ActorReference $actor,
        string $name,
    ): void {
        $inboxId = $this->chats->open($actor, $chat->title ?? $name);

        $this->keys->forPart('start', fn () => $this->commands->run(new StartProfileMainCommand(
            strtolower((string) Str::ulid()),
            $actor->id,
            ProfileKey::from(ProfileBase::mainAgent()->key),
            ModelSelection::fromInput($command->model),
            $command->driver,
            chosenAccount: $command->account,
            effort: $chat->effort,
        )));

        // A message numbers itself in a transaction of its own, so the first one goes out once the new chat commits.
        if ($chat->firstMessage !== null) {
            $this->facts->publishAfterCommit(new NewChatOpened($actor->id, $inboxId, $chat->firstMessage));
        }
    }
}
