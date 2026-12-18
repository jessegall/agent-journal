<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartTerminalSession;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Chat\ChatApi;
use Domain\Chat\Data\CreateChatData;
use Domain\Core\Actors\Models;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Exceptions\TerminalAccountRefused;
use Domain\Terminals\Jobs\AddAgentToChosenProfile;
use Domain\Terminals\Models\TerminalChat;
use Generator;

#[Handles(StartTerminalSessionCommand::class)]
final readonly class StartTerminalSessionHandler extends CommandHandler
{
    /**
     * The run type.
     */
    private const string RUN_TYPE = 'driver_run';

    public function __construct(
        private AgentsApi $agents,
        private ChatApi $chats,
        private InboxesApi $inboxes,
        private CommandBus $commands,
        private ProjectsApi $projects,
    ) {}

    /**
     * Starts the terminal's chat through Chat, as every chat starts, on the terminal driver, and its driver run, in one transaction, and gives back the run;
     * a start code that made a chat before gives back that chat's run.
     *
     * @param  StartTerminalSessionCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, AddAgentToChosenProfile|PublishAgentFilesCommand, mixed, DriverRun|DriverRunResource>
     */
    public function handle(StartTerminalSessionCommand $command, Actor $actor): Generator
    {
        $startedChat = TerminalChat::query()->withStartCode($command->chat->startCode)->option();
        $isStartedBefore = $startedChat->isDefined();

        if ($isStartedBefore) {
            return DriverRun::query()->findOrFail($startedChat->get()->driver_run_id);
        }

        $local = Account::query()->localOf($command->authenticatedActorId, $command->provider)->option();
        $chosen = $command->accountId->map(static fn (string $id): Account => self::usableAccount($command, $id));

        return yield from $this->startChat($command, $actor, $local, $chosen);
    }

    /**
     * Creates the user's local account when they have none, the chat about the project with its agent on the chosen account
     * or else the local one, the driver run of that agent working in the project, and the terminal chat that holds them.
     *
     * @param  StartTerminalSessionCommand  $command
     * @param  Actor  $actor
     * @param  Option<Account>  $local
     * @param  Option<Account>  $chosen
     * @return Generator<int, AddAgentToChosenProfile|PublishAgentFilesCommand, mixed, DriverRunResource>
     */
    private function startChat(
        StartTerminalSessionCommand $command,
        Actor $actor,
        Option $local = new None(),
        Option $chosen = new None(),
    ): Generator {
        $workingFolder = $this->projects->workingFolderOf($command->projectId);
        $isLocalNeeded = $local->isEmpty();

        if ($isLocalNeeded) {
            $data = CreateLocalAccountData::from(['provider' => $command->provider]);

            $this->commands->dispatch(new CreateLocalAccountCommand($command->localAccountId, $data));
        }

        $localId = $local->map(self::idOf(...))->getOrElse($command->localAccountId);
        $accountId = $chosen->map(self::idOf(...))->getOrElse($localId);

        $project = RecordReference::to(Project::class, $command->projectId);

        $chatData = CreateChatData::from([
            'label' => $command->data->name,
            'model' => $command->data->model,
            'effort' => $command->data->effort,
            'driver' => $command->data->driver,
        ]);

        $inboxId = $this->chats->createChat($accountId, $chatData, None::create(), None::create(), new Some($project));
        $agentActorId = $this->agentOf($inboxId);

        $run = $this->commands->dispatch(new CreateDriverRunCommand(
            $agentActorId,
            $inboxId,
            $command->tokenHash,
            $command->data->driver,
            DriverRunType::Terminal,
            workingFolder: $workingFolder,
        ));

        $agent = RecordReference::to(Models\Actor::class, $agentActorId);
        $inboxReference = RecordReference::to(Inbox::class, $inboxId);
        $runReference = new RecordReference(self::RUN_TYPE, $run->id);

        TerminalChat::create($actor, $project, $agent, $inboxReference, $runReference, $command->chat);

        yield new AddAgentToChosenProfile($agentActorId, $command->chat->tabChoices);
        yield new PublishAgentFilesCommand([$agentActorId]);

        return $run;
    }

    /**
     * The actor of the agent of the new chat.
     */
    private function agentOf(string $inboxId): string
    {
        $memberIds = $this->inboxes->memberIdsOf($inboxId);

        return $this->agents->newestOfActorIds($memberIds)->get()->actor_id;
    }

    /**
     * The account of the id when the user may run the program on it: their own account of the program, or one the
     * journal holds for it; refused otherwise.
     */
    private static function usableAccount(StartTerminalSessionCommand $command, string $id): Account
    {
        return Account::query()
            ->usableBy($command->authenticatedActorId, $command->provider)
            ->whereKey($id)
            ->option()
            ->getOrThrow(TerminalAccountRefused::notUsable());
    }

    /**
     * The account's id.
     */
    private static function idOf(Account $account): string
    {
        return $account->id;
    }
}
