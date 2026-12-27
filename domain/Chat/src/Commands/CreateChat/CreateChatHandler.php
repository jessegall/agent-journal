<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Dto\ChatMachineStart;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Chat\Support\ChatMachineChoices;
use Domain\Chat\Support\NewAgentChoices;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentChoice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Generator;

#[Handles(CreateChatCommand::class)]
final readonly class CreateChatHandler extends CommandHandler
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private NewAgentChoices $choices,
        private CommandBus $commands,
        private ChatMachineChoices $machines,
    ) {}

    /**
     * Creates the chat's agent and its inbox in one transaction, gives the agent what was chosen for it, writes the first
     * message, and gives back both.
     *
     * @param  CreateChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, ChatStartedInProject, mixed, StartedConversationData>
     */
    public function handle(CreateChatCommand $command, Account $account): Generator
    {
        $conversation = $this->startConversation($command, $account);

        $this->choices->giveTo($conversation->agentActorId, $command->choices);

        foreach ($command->setup as $setup) {
            $choice = new AgentChoice($account->provider, $command->data->model, $command->data->effort);

            $setup->setUp($conversation->agentActorId, $choice);
        }

        foreach ($command->machine as $machine) {
            $this->prepareMachine($command, $account, $conversation, $machine);
        }

        yield from $this->linkChat($conversation, $command);

        foreach ($command->message as $message) {
            $this->inboxes->send($conversation->inbox->id, body: $message->body, files: $message->files);
        }

        return $conversation;
    }

    /**
     * Starts a conversation of the acting actor with a new agent on the account.
     */
    private function startConversation(CreateChatCommand $command, Account $account): StartedConversationData
    {
        $data = $command->data;
        $driver = $command->machine->isDefined() ? $account->provider->relayDriver() : self::driverOf($data, $account);

        return $this->agents->startConversation(
            $command->accountId,
            $data->label,
            $driver,
            $data->model,
            $data->effort,
        );
    }

    /**
     * Prepares the selected machine with the existing conversation and account choices.
     */
    private function prepareMachine(
        CreateChatCommand $command,
        Account $account,
        StartedConversationData $conversation,
        string $machine,
    ): void {
        $project = $command->project->filter(static fn (): bool => $command->data->isRepositoryOpened)
            ->getOrThrow(ChatStartRefused::machineNeedsProject());

        $start = new ChatMachineStart(
            $machine,
            $project,
            $conversation,
            $account->provider,
            $command->data->label,
            $command->sourceInbox,
        );

        $this->machines->prepare($start);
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
            yield new ChatStartedInProject(
                $inboxId,
                $conversation->agentActorId,
                $project,
                $command->data->folder,
                $command->data->isRepositoryOpened,
                $command->machine->isDefined(),
            );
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
        return Option::given($data->driver)->getOrElse($account->provider->agentDriver());
    }
}
