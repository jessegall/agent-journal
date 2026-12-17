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
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Actors\Models;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Exceptions\TerminalAccountRefused;
use Domain\Terminals\Jobs\AddAgentToChosenProfile;
use Domain\Terminals\Models\TerminalChat;
use Generator;
use PhpOption\Option;

#[Handles(StartTerminalSessionCommand::class)]
final readonly class StartTerminalSessionHandler extends CommandHandler
{
    /**
     * The run type.
     */
    private const string RUN_TYPE = 'driver_run';

    public function __construct(
        private AgentsApi $agents,
        private CommandBus $commands,
        private ProjectsApi $projects,
    ) {}

    /**
     * Creates the terminal's chat, its agent, their inbox and the driver run in one transaction, and gives back the run;
     * a start code that made a chat before gives back that chat's run.
     *
     * @param  StartTerminalSessionCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, AddAgentToChosenProfile|CreateLinkCommand|PublishAgentFilesCommand, mixed, DriverRun|DriverRunResource>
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
     * Creates the user's local account when they have none, which keeps how a waiting message reaches their program, the agent's actor, the agent on the
     * chosen account or else the local one, the inbox of the user and the agent, the driver run of that actor working in the
     * project, and the chat that holds them.
     *
     * @param  StartTerminalSessionCommand  $command
     * @param  Actor  $actor
     * @param  Option<Account>  $local
     * @param  Option<Account>  $chosen
     * @return Generator<int, AddAgentToChosenProfile|CreateLinkCommand|PublishAgentFilesCommand, mixed, DriverRunResource>
     */
    private function startChat(
        StartTerminalSessionCommand $command,
        Actor $actor,
        Option $local,
        Option $chosen,
    ): Generator {
        $workingFolder = $this->projects->workingFolderOf($command->projectId);
        $isLocalNeeded = $local->isEmpty();

        if ($isLocalNeeded) {
            $data = CreateLocalAccountData::from(['provider' => $command->provider]);

            $this->commands->dispatch(new CreateLocalAccountCommand($command->localAccountId, $data));
        }

        $localId = $local->map(self::idOf(...))->getOrElse($command->localAccountId);
        $accountId = $chosen->map(self::idOf(...))->getOrElse($localId);

        $agentData = CreateAgentData::from([
            'driver' => $command->data->driver,
            'model' => $command->data->model,
            'effort' => $command->data->effort,
        ]);

        $conversationData = StartConversationData::from(['label' => $command->data->name, 'agent' => $agentData]);
        $conversation = $this->agents->startConversation($accountId, $conversationData);

        $run = $this->commands->dispatch(new CreateDriverRunCommand(
            $conversation->agentActorId,
            InboxSubject::of($conversation->inboxId),
            $command->tokenHash,
            $command->data->driver,
            $workingFolder,
            DriverRunType::Terminal,
        ));

        $project = RecordReference::to(Project::class, $command->projectId);
        $agent = RecordReference::to(Models\Actor::class, $conversation->agentActorId);
        $inboxReference = RecordReference::to(Inbox::class, $conversation->inboxId);
        $runReference = new RecordReference(self::RUN_TYPE, $run->id);

        TerminalChat::create($actor, $project, $agent, $inboxReference, $runReference, $command->chat);

        yield new CreateLinkCommand($inboxReference->toText(), $project->toText());

        yield new AddAgentToChosenProfile($conversation->agentActorId, $command->chat->tabChoices);
        yield new PublishAgentFilesCommand([$conversation->agentActorId]);

        return $run;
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
