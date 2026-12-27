<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartTerminalSession;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Data\CreateChatData;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Models\Project;
use Domain\Terminals\Exceptions\TerminalAccountRefused;
use Domain\Terminals\Jobs\AddAgentToChosenProfile;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalAccounts;
use Domain\Terminals\Support\TerminalRunStarter;
use Generator;

#[Handles(StartTerminalSessionCommand::class)]
final readonly class StartTerminalSessionHandler extends CommandHandler
{
    public function __construct(
        private ActorResolver $actors,
        private ChatApi $chats,
        private LocalAccounts $localAccounts,
        private TerminalRunStarter $runs,
        private AccountsApi $accounts,
    ) {}

    /**
     * Starts the terminal's chat through Chat, as every chat starts, on the terminal driver, and its driver run, in one transaction, and gives back the run;
     * a start code that made a chat before gives back that chat's run.
     *
     * @param  StartTerminalSessionCommand  $command
     * @param  ProjectContract  $project
     * @param  Actor  $actor
     * @return Generator<int, AddAgentToChosenProfile|PublishAgentFilesCommand, mixed, DriverRun>
     */
    public function handle(StartTerminalSessionCommand $command, ProjectContract $project, Actor $actor): Generator
    {
        $startedChat = TerminalChat::query()->withStartCode($command->chat->startCode)->option();

        if ($startedChat->isDefined()) {
            return $startedChat->get()->getDriverRun();
        }

        $accountId = $this->accountIdOf($command);

        return yield from $this->startChat($command, $project, $actor, $accountId);
    }

    /**
     * Creates the chat about the project with its agent on the account, the driver run of that agent working in the
     * project, and the terminal chat that holds them.
     *
     * @param  StartTerminalSessionCommand  $command
     * @param  ProjectContract  $project
     * @param  Actor  $actor
     * @param  string  $accountId
     * @return Generator<int, AddAgentToChosenProfile|PublishAgentFilesCommand, mixed, DriverRun>
     */
    private function startChat(
        StartTerminalSessionCommand $command,
        ProjectContract $project,
        Actor $actor,
        string $accountId,
    ): Generator {
        $subject = RecordReference::to(Project::class, $command->projectId);

        $chat = CreateChatData::new(
            $command->data->name,
            $command->data->model,
            $command->data->effort,
            driver: $command->data->driver,
        );

        $conversation = $this->chats->createChat($accountId, $chat, new Some($subject));

        $agentActorId = $conversation->agentActorId;

        $run = $this->runs->start(
            $agentActorId,
            $conversation->inbox->id,
            $command->tokenHash,
            $command->data->driver,
            $project,
            $command->chat->isInCopy,
            $command->executionHost,
            $command->linkedFolder,
        );

        $agent = $this->actors->actorOf($agentActorId);

        TerminalChat::create($actor, $project, $agent, $conversation->inbox, $run, $command->chat);

        yield new AddAgentToChosenProfile($agentActorId, $command->chat->tabChoices);
        yield new PublishAgentFilesCommand([$agentActorId]);

        return $run;
    }

    /**
     * The id of the account the driver runs on: the one chosen, when the user may use it, or else their local one, which
     * every user of the driver in a terminal has.
     */
    private function accountIdOf(StartTerminalSessionCommand $command): string
    {
        $localId = $this->localAccounts->idFor($command->authenticatedActorId, $command->provider);

        foreach ($command->accountId as $accountId) {
            return $this->usableAccount($command, $accountId)->id;
        }

        return $localId;
    }

    /**
     * The account of the id when the user may run the driver on it: their own account of the driver, or one the
     * journal holds for it; refused otherwise.
     */
    private function usableAccount(StartTerminalSessionCommand $command, string $id): AccountContract
    {
        $filters = AccountFilters::usableBy($command->authenticatedActorId, $command->provider)->only($id);

        return $this->accounts->findFirst($filters)
            ->getOrThrow(TerminalAccountRefused::notUsable());
    }
}
