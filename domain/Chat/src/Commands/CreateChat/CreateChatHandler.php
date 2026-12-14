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
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Profiles\ProfilesApi;
use Generator;

#[Handles(CreateChatCommand::class)]
final readonly class CreateChatHandler extends CommandHandler
{
    public function __construct(
        private AgentsApi $agents,
        private ProfilesApi $profiles,
        private InboxesApi $inboxes,
        private ActorsApi $actors,
    ) {}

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
        return yield $this->atomic($this->stepsOf($command, $account));
    }

    /**
     * Creates the agent's actor, the agent on the account and on its profile, the inbox between the actor and the agent,
     * and the inbox's link to the record it is about.
     *
     * @param  CreateChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, BusMessage, mixed, InboxResource>
     */
    private function stepsOf(CreateChatCommand $command, Account $account): Generator
    {
        $actorId = $command->authenticatedActorId;

        $participant = yield $this->actors->createActorCommand();

        $agentData = self::agentDataOf($command->data, $account);

        yield $this->agents->createAgentCommand($participant->id, $command->accountId, $agentData);

        foreach ($command->profileId as $profileId) {
            yield $this->profiles->addProfileAgentCommand($profileId, $participant->id);
        }

        $inboxData = CreateInboxData::from(['label' => $command->data->label]);

        $inbox = yield $this->inboxes->createInboxCommand($inboxData, [$actorId, $participant->id]);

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
