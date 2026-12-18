<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\Concerns;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Generator;

/**
 * The steps that start a chat: its agent's actor, the agent on the account, the inbox between the actor and the agent,
 * and the inbox's link to the record it is about. A handler that uses it takes the APIs it names and puts the agent on
 * its profile itself.
 */
trait StartsChats
{
    /**
     * Starts a conversation of the acting actor with a new agent on the account.
     *
     * @param  Account  $account
     * @param  string  $accountId
     * @param  CreateChatData  $data
     * @return StartedConversationData
     */
    private function startConversation(
        Account $account,
        string $accountId,
        CreateChatData $data,
    ): StartedConversationData {
        $conversationData = StartConversationData::from([
            'label' => $data->label,
            'agent' => self::agentDataOf($data, $account),
        ]);

        return $this->agents->startConversation($accountId, $conversationData);
    }

    /**
     * Starts the chat in its project and links its inbox to the record it is about, and gives back the inbox.
     *
     * @param  StartedConversationData  $conversation
     * @param  CreateChatData  $data
     * @param  Option<string>  $projectId
     * @param  Option<RecordReference>  $subject
     * @return Generator<int, ChatStartedInProject, mixed, InboxResource>
     */
    private function linkChat(
        StartedConversationData $conversation,
        CreateChatData $data,
        Option $projectId = new None(),
        Option $subject = new None(),
    ): Generator {
        $inbox = $this->inboxes->findOrFail($conversation->inboxId)->asResource();

        foreach ($projectId as $projectId) {
            yield new ChatStartedInProject($inbox->id, $conversation->agentActorId, $projectId, $data->folderMode);
        }

        foreach ($subject as $subject) {
            $source = RecordReference::to(Inbox::class, $inbox->id);

            $this->commands->dispatch(new CreateLinkCommand($source->toText(), $subject->toText()));
        }

        return $inbox;
    }

    /**
     * The chat's agent: on the driver chosen for it or else the account's chat driver, with the chosen model and effort.
     *
     * @param  CreateChatData  $data
     * @param  Account  $account
     * @return CreateAgentData
     */
    private static function agentDataOf(CreateChatData $data, Account $account): CreateAgentData
    {
        $driver = $account->provider->agentDriver();

        if (is_string($data->driver)) {
            $driver = $data->driver;
        }

        return CreateAgentData::from(['driver' => $driver, 'model' => $data->model, 'effort' => $data->effort]);
    }
}
