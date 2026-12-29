<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\StartedChatData;
use Domain\Chat\Dto\ChatStartRequest;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Chat\Support\ChatAgentSetup;
use Domain\Chat\Support\ChatMachineChoices;
use Domain\Chat\Support\ChatStartReceipts;
use Domain\Chat\Support\NewAgentChoices;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentsApi;
use App\Engine\Drivers\Dto\AgentChoice;
use Domain\Core\Agents\Dto\OnServer;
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
        private CurrentActor $current,
        private ChatStartReceipts $receipts,
    ) {}

    /**
     * Creates the chat's agent and its inbox in one transaction, gives the agent what was chosen for it, writes the first
     * message, and gives back both. The same request under one key gives back the chat it started before.
     *
     * @param  CreateChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, ChatStartedInProject, mixed, StartedChatData>
     */
    public function handle(CreateChatCommand $command, Account $account): Generator
    {
        $user = $this->current->actor();
        $request = $command->requestKey->map(ChatStartRequest::ofUser(?, $command));

        foreach ($this->receipts->previousOf($user, $user, $request) as $previous) {
            return $previous;
        }

        $chat = $this->startChat($command, $account);

        yield from $this->linkChat($chat, $command);

        foreach ($command->message as $message) {
            $this->inboxes->send($chat->inbox->id, body: $message->body, files: $message->files);
        }

        $this->receipts->keep($user, $chat, $request);

        return $chat;
    }

    /**
     * Starts a chat of the acting actor with a new agent on the account, which gets what was chosen for it.
     */
    private function startChat(CreateChatCommand $command, Account $account): StartedChatData
    {
        $data = $command->data;
        $setup = new ChatAgentSetup($this->choices, $command->choices, $account->provider, $data, $command->setup);

        $started = $this->agents->start(
            $this->placeFor($command),
            new AgentChoice($account->provider, $data->model, $data->effort),
            $data->label,
            new Some($this->accountIdFor($command, $account)),
            setup: new Some($setup),
        );

        return StartedChatData::ofConversation($started->conversation());
    }

    /**
     * The id of the account the agent works on: the one chosen, or on a connected machine the one that signs in there.
     */
    private function accountIdFor(CreateChatCommand $command, Account $account): string
    {
        if ($command->machine->isEmpty()) {
            return $account->id;
        }

        $ownerId = $this->current->actor()->actorId();

        return $this->machines->accountFor($ownerId, $account->provider, new Some($account->id));
    }

    /**
     * Where the agent of the chat runs: on the machine chosen, at the place given, or else on the server of the journal.
     */
    private function placeFor(CreateChatCommand $command): AgentPlace
    {
        $project = $command->project->filter(static fn (): bool => $command->data->isRepositoryOpened);

        return $command->machine
            ->map($this->machines->placeOn(?, $project, $command->sourceInbox))
            ->orElse($command->place)
            ->getOrElse(new OnServer());
    }

    /**
     * Starts the chat in its project and links its inbox to the record it is about.
     *
     * @param  StartedChatData  $chat
     * @param  CreateChatCommand  $command
     * @return Generator<int, ChatStartedInProject, mixed, void>
     */
    private function linkChat(StartedChatData $chat, CreateChatCommand $command): Generator
    {
        $inboxId = $chat->inbox->id;

        foreach ($command->project as $project) {
            yield new ChatStartedInProject(
                $inboxId,
                $chat->agentActorId,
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
}
