<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Generator;

#[Handles(CreateChatCommand::class)]
final readonly class CreateChatHandler extends CommandHandler
{
    public function __construct(
        private AgentsApi $agents,
        private ProfilesApi $profiles,
        private InboxesApi $inboxes,
        private ToolkitsApi $toolkits,
        private CommandBus $commands,
    ) {}

    /**
     * Creates the chat's agent and its inbox in one transaction, puts the agent on the chosen or hidden
     * profile and on the chosen image, writes the first message, and
     * gives back both.
     *
     * @param  CreateChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, ChatStartedInProject, mixed, StartedConversationData>
     */
    public function handle(CreateChatCommand $command, Account $account): Generator
    {
        $conversation = $this->startConversation($command, $account);

        $this->addToProfile($conversation->agentActorId, $command, $account);

        foreach ($command->imageId as $imageId) {
            $this->toolkits->chooseImageFor($conversation->agentActorId, $imageId);
        }

        yield from $this->linkChat($conversation, $command);

        foreach ($command->message as $message) {
            $this->inboxes->send($conversation->inbox->id, body: $message->body, files: $message->files);
        }

        return $conversation;
    }

    /**
     * Puts the chat's agent on the chosen profile or the hidden one, when the chat has either.
     */
    private function addToProfile(string $agentActorId, CreateChatCommand $command, Account $account): void
    {
        foreach ($command->profileId as $profileId) {
            $this->profiles->addAgent($profileId, $agentActorId);
        }

        foreach ($command->hiddenProfile as $hidden) {
            $this->profiles->addHiddenAgent(
                $agentActorId,
                $hidden,
                $account->provider,
                $command->data->model,
                $command->data->effort,
            );
        }
    }

    /**
     * Starts a conversation of the acting actor with a new agent on the account.
     */
    private function startConversation(CreateChatCommand $command, Account $account): StartedConversationData
    {
        $data = $command->data;

        return $this->agents->startConversation(
            $command->accountId,
            $data->label,
            self::driverOf($data, $account),
            $data->model,
            $data->effort,
        );
    }

    /**
     * Starts the chat in its project and links its inbox to the record it is about.
     *
     * @param  StartedConversationData  $conversation
     * @param  CreateChatCommand  $command
     * @return Generator<int, ChatStartedInProject, mixed, void>
     */
    private function linkChat(StartedConversationData $conversation, CreateChatCommand $command): Generator
    {
        $inboxId = $conversation->inbox->id;

        foreach ($command->project as $project) {
            yield new ChatStartedInProject($inboxId, $conversation->agentActorId, $project, $command->data->folder);
        }

        foreach ($command->subject as $subject) {
            $source = RecordReference::to(Inbox::class, $inboxId);

            $this->commands->dispatch(new CreateLinkCommand($source->toText(), $subject->toText()));
        }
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
