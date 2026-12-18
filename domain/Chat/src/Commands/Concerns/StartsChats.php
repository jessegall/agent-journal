<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\Concerns;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Events\ChatStartedInProject;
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
        $driver = self::driverOf($data, $account);

        return $this->agents->startConversation($accountId, $data->label, $driver, $data->model, $data->effort);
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
        $inbox = $this->inboxes->findOrFail($conversation->inboxId);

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
     * The driver chosen for the chat's agent, or else the account's chat driver.
     *
     * @param  CreateChatData  $data
     * @param  Account  $account
     * @return class-string<Driver>
     */
    private static function driverOf(CreateChatData $data, Account $account): string
    {
        $driver = $account->provider->agentDriver();

        if (is_string($data->driver)) {
            $driver = $data->driver;
        }

        return $driver;
    }
}
