<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkspaceMode;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\StartedChatData;
use Domain\Chat\Dto\ChatStartRequest;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Chat\Support\ChatAgentSetup;
use Domain\Chat\Support\ChatFolderChoices;
use Domain\Chat\Support\ChatMachineChoices;
use Domain\Chat\Support\ChatStartReceipts;
use Domain\Chat\Support\NewAgentChoices;
use Domain\Chat\Support\ProjectChoiceReader;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Enums\InboxListing;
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
        private ProjectChoiceReader $projects,
        private ChatFolderChoices $folders,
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

        foreach ($command->extensionDomain as $extensionDomain) {
            $listing = $command->listing->getOrElse(InboxListing::Listed);

            $this->inboxes->changeListing($chat->inbox->id, $extensionDomain, $listing);
        }

        yield from $this->linkChat($chat, $command);

        foreach ($command->message as $message) {
            $typed = new Some(MessageCopy::typedOnPage());

            $this->inboxes->send($chat->inbox->id, body: $message->body, copy: $typed, files: $message->files);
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
        $default = new AgentChoice($account->provider, $data->model, $data->effort);
        $choice = $command->agentChoice->getOrElse($default);
        $setup = new ChatAgentSetup($this->choices, $command->choices, $choice->driver, $data, $command->setup);
        $accountId = Option::when($command->accountWasChosen, static fn (): string => $account->id);
        $place = $this->placeFor($command);

        if ($command->workspace->filter(static fn (WorkspaceMode $mode): bool => $mode->isWorktree())->isDefined()) {
            $project = $command->project->getOrThrow(ChatStartRefused::worktreeNeedsProject());

            $this->projects->requireOffered($project);

            if (! $place instanceof OnServer) {
                throw ChatStartRefused::worktreeNeedsServer();
            }
        }

        $started = $this->agents->start(
            $place,
            $choice,
            $data->label,
            $accountId,
            setup: new Some($setup),
        );

        return StartedChatData::ofConversation($started->conversation());
    }

    /**
     * Where the agent of the chat runs: in the folder or on the machine chosen, at the place given, or else on the server
     * of the journal.
     */
    private function placeFor(CreateChatCommand $command): AgentPlace
    {
        foreach ($command->linkedFolder as $folder) {
            $chosen = $command->project->getOrThrow(ChatStartRefused::unknownFolder());

            return $this->folders->placeOf($folder, $chosen);
        }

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
                $command->machine->isDefined() || $command->linkedFolder->isDefined(),
                $command->workspace,
            );
        }

        foreach ($command->subject as $subject) {
            $source = RecordReference::to(Inbox::class, $inboxId);

            $this->commands->dispatch(new CreateLinkCommand($source->toText(), $subject->toText()));
        }
    }
}
