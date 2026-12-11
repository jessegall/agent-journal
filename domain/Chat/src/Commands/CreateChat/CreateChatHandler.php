<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Agents\Data\CreateAgentData;
use Domain\Chat\Data\CreateChatData;
use Domain\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Resources\InboxResource;
use Generator;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

#[Handles(CreateChatCommand::class)]
final readonly class CreateChatHandler extends CommandHandler
{
    /**
     * Creates the chat's agent and its inbox in one transaction, and gives back the inbox.
     *
     * @return Generator<int, AtomicCommandBatch, InboxResource, InboxResource>
     */
    public function handle(CreateChatCommand $command, Actor $actor, Account $account, CreateChatData $data): Generator
    {
        $agentData = self::agentDataOf($data, $account, $command->projectId);

        return yield $this->atomic(self::stepsOf($actor, $data->label, $agentData));
    }

    /**
     * Creates the agent's actor, the agent, and the inbox between the actor and the agent.
     *
     * @return Generator<int, BusMessage, mixed, void>
     */
    private static function stepsOf(Actor $actor, string $label, CreateAgentData $agentData): Generator
    {
        $actorId = $actor->getKey();
        $participant = yield new CreateActorCommand($actorId);
        yield new CreateAgentCommand($actorId, $participant->id, $agentData);
        $members = [
            $actorId,
            $participant->id,
        ];
        yield new CreateInboxCommand($actorId, new CreateInboxData($label), $members);
    }

    /**
     * The chat's agent: on the account's chat driver, with the chosen model, effort and project.
     *
     * @param  Option<string>  $projectId
     * @return CreateAgentData
     */
    private static function agentDataOf(CreateChatData $data, Account $account, Option $projectId): CreateAgentData
    {
        return CreateAgentData::from([
            'driver' => $account->provider->agentDriver(),
            'model' => $data->model,
            'accountId' => $account->id,
            'effort' => $data->effort,
            'projectId' => $projectId->getOrElse(Optional::create()),
        ]);
    }
}
