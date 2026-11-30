<?php

declare(strict_types=1);

namespace App\Agents\Commands\CreateMainAgent;

use App\Agents\Commands\CreateAgent\CreateAgentCommand;
use App\Agents\Commands\StartProfileMain\StartProfileMainCommand;
use App\Agents\Contracts\MainAgentConversations;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\RequestKey;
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
 * keeps the chosen driver, model, account and effort for its starts; a new conversation from the dialog then opens
 * under its title, its agent starts and the first message goes out, all inside this one command.
 */
final readonly class CreateMainAgentHandler implements CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private MainAgentConversations $conversations,
        private RequestKey $keys,
    ) {}

    /**
     * @return Generator<int, CreateAgentCommand, mixed, ActorReference>
     */
    public function handle(CreateMainAgentCommand $command): Generator
    {
        // The name the owner gave the new conversation names its agent; with none it is numbered.
        $name = $command->conversation?->title ?? 'Agent '.(Agent::query()->count() + 1);

        $actor = yield new CreateAgentCommand(
            $name,
            ProfileBase::mainAgent()->key,
            $command->workspace,
            $command->access,
        );

        AgentStartChoice::create(
            $actor->id,
            $command->driver,
            $command->model,
            $command->account,
            $command->conversation?->effort,
        );

        if ($command->conversation !== null) {
            $this->startConversation($command, $actor, $name);
        }

        return $actor;
    }

    private function startConversation(
        CreateMainAgentCommand $command,
        ActorReference $actor,
        string $name,
    ): void {
        $conversation = $command->conversation;
        assert($conversation !== null);

        $this->conversations->open($actor, $name);

        $this->keys->forPart('start', fn () => $this->commands->run(new StartProfileMainCommand(
            strtolower((string) Str::ulid()),
            $actor->id,
            ProfileKey::from(ProfileBase::mainAgent()->key),
            ModelSelection::fromInput($command->model),
            $command->driver,
            chosenAccount: $command->account,
            effort: $conversation->effort,
        )));
    }
}
