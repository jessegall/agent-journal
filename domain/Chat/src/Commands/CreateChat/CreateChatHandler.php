<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Generator;

#[Handles(CreateChatCommand::class)]
final readonly class CreateChatHandler extends CommandHandler
{
    private const string INBOX_TYPE = 'inbox';

    /**
     * Creates the chat's agent and its inbox in one transaction, and gives back the inbox.
     *
     * @param  CreateChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, AtomicCommandBatch, InboxResource, InboxResource>
     */
    public function handle(CreateChatCommand $command, Account $account): Generator
    {
        return yield $this->atomic(self::stepsOf($command, $account));
    }

    /**
     * Creates the agent's actor, the agent on the account and on its profile, the inbox between the actor and the agent,
     * and the inbox's link to the record it is about.
     *
     * @param  CreateChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, BusMessage, mixed, InboxResource>
     */
    private static function stepsOf(CreateChatCommand $command, Account $account): Generator
    {
        $actorId = $command->authenticatedActorId;

        $participant = yield new CreateActorCommand();

        $agentData = self::agentDataOf($command->data, $account);

        yield new CreateAgentCommand($participant->id, $command->accountId, $agentData);

        foreach ($command->profileId as $profileId) {
            yield new AddProfileAgentCommand($profileId, $participant->id);
        }

        $inboxData = CreateInboxData::from(['label' => $command->data->label]);

        $inbox = yield new CreateInboxCommand($inboxData, [$actorId, $participant->id]);

        foreach ($command->projectId as $projectId) {
            yield new ChatStartedInProject($inbox->id, $participant->id, $projectId, $command->data->folderMode);
        }

        foreach ($command->subject as $subject) {
            $source = new RecordReference(self::INBOX_TYPE, $inbox->id);

            yield new CreateLinkCommand($source->toText(), $subject->toText());
        }

        return $inbox;
    }

    /**
     * The chat's agent: on the account's chat driver, with the chosen model and effort.
     *
     * @param  CreateChatData  $data
     * @param  Account  $account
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
