<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Resources\InboxResource;
use Generator;
use PhpOption\Option;

/**
 * The steps that start a chat: its agent's actor, the agent on the account and its profile, the inbox between the actor
 * and the agent, and the inbox's link to the record it is about. A handler that uses it takes the four APIs it names.
 */
trait StartsChats
{
    private const string INBOX_TYPE = 'inbox';

    /**
     * Creates the agent's actor, the agent on the account and on its profile, the inbox between the actor and the agent,
     * and the inbox's link to the record it is about.
     *
     * @param  Actor  $actor
     * @param  Account  $account
     * @param  string  $accountId
     * @param  CreateChatData  $data
     * @param  Option<string>  $projectId
     * @param  Option<string>  $profileId
     * @param  Option<RecordReference>  $subject
     * @return Generator<int, ChatStartedInProject, mixed, InboxResource>
     */
    private function startChat(
        Actor $actor,
        Account $account,
        string $accountId,
        CreateChatData $data,
        Option $projectId,
        Option $profileId,
        Option $subject,
    ): Generator {
        $created = $this->actors->create();
        $participant = $this->actors->findOrFail($created->id);
        $agentData = self::agentDataOf($data, $account);

        $this->agents->create($participant, $accountId, $agentData);

        foreach ($profileId as $profileId) {
            $this->profiles->addAgent($profileId, $participant->id);
        }

        $inboxData = CreateInboxData::from(['label' => $data->label]);
        $inbox = $this->inboxes->create($inboxData, [$actor, $participant]);

        foreach ($projectId as $projectId) {
            yield new ChatStartedInProject($inbox->id, $participant->id, $projectId, $data->folderMode);
        }

        foreach ($subject as $subject) {
            $source = new RecordReference(self::INBOX_TYPE, $inbox->id);

            $this->commands->dispatch(new CreateLinkCommand($source->toText(), $subject->toText()));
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
