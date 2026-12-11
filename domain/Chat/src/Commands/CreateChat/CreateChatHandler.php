<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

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
use PhpOption\Some;

#[Handles(CreateChatCommand::class)]
final readonly class CreateChatHandler extends CommandHandler
{
    /**
     * Creates the chat's agent and its inbox in one transaction, and gives back the inbox.
     *
     * @return Generator<int, AtomicCommandBatch, InboxResource, InboxResource>
     */
    public function handle(CreateChatCommand $command, Account $account): Generator
    {
        return yield $this->atomic(self::stepsOf($command, $account));
    }

    /**
     * Creates the agent's actor, the agent on the account, and the inbox between the actor and the agent.
     *
     * @return Generator<int, BusMessage, mixed, void>
     */
    private static function stepsOf(CreateChatCommand $command, Account $account): Generator
    {
        $actorId = $command->actorId;
        $participant = yield new CreateActorCommand($actorId);
        $agentData = self::agentDataOf($command->data, $account);
        $accountId = new Some($command->accountId);
        yield new CreateAgentCommand($actorId, $participant->id, $agentData, $accountId, $command->projectId);
        $members = [
            $actorId,
            $participant->id,
        ];
        yield new CreateInboxCommand($actorId, new CreateInboxData($command->data->label), $members);
    }

    /**
     * The chat's agent: on the account's chat driver, with the chosen model and effort.
     *
     * @return CreateAgentData
     */
    private static function agentDataOf(CreateChatData $data, Account $account): CreateAgentData
    {
        return CreateAgentData::from([
            'driver' => $account->provider->agentDriver(),
            'model' => $data->model,
            'effort' => $data->effort,
        ]);
    }
}
