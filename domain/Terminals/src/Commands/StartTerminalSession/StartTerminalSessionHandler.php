<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartTerminalSession;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Models\Project;
use Domain\Terminals\Models\TerminalChat;
use Generator;
use PhpOption\Option;

#[Handles(StartTerminalSessionCommand::class)]
final readonly class StartTerminalSessionHandler extends CommandHandler
{
    private const string PROJECT_SUBJECT_PREFIX = 'project:';

    private const string ACTOR_TYPE = 'actor';

    private const string INBOX_TYPE = 'inbox';

    private const string RUN_TYPE = 'driver_run';

    public function __construct(
        private AgentsApi $agents,
        private ActorsApi $actors,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Creates the terminal's chat, its agent, their inbox and the driver run in one transaction, and gives back the run;
     * a start code that made a chat before gives back that chat's run.
     *
     * @param  StartTerminalSessionCommand  $command
     * @param  Actor  $actor
     * @param  Project  $project
     * @return Generator<int, AtomicCommandBatch, DriverRunResource, DriverRun|DriverRunResource>
     */
    public function handle(StartTerminalSessionCommand $command, Actor $actor, Project $project): Generator
    {
        $startedChat = TerminalChat::query()->withStartCode($command->chat->startCode)->option();
        $isStartedBefore = $startedChat->isDefined();

        if ($isStartedBefore) {
            return DriverRun::query()->findOrFail($startedChat->get()->driver_run_id);
        }

        $local = Account::query()->localOf($command->authenticatedActorId, $command->provider)->option();

        return yield $this->atomic($this->stepsOf($command, $actor, $project, $local));
    }

    /**
     * Creates the user's local account when they have none, the agent's actor, the agent on that account, the inbox of
     * the user and the agent, the driver run of that actor working in the project, and the chat that holds them.
     *
     * @param  StartTerminalSessionCommand  $command
     * @param  Actor  $actor
     * @param  Project  $project
     * @param  Option<Account>  $local
     * @return Generator<int, BusMessage, mixed, DriverRunResource>
     */
    private function stepsOf(
        StartTerminalSessionCommand $command,
        Actor $actor,
        Project $project,
        Option $local,
    ): Generator {
        if ($local->isEmpty()) {
            $data = CreateLocalAccountData::from(['provider' => $command->provider]);

            yield new CreateLocalAccountCommand($command->localAccountId, $data);
        }

        $accountId = $local->map(self::idOf(...))->getOrElse($command->localAccountId);

        $participant = yield $this->actors->createActorCommand();
        yield $this->agents->createAgentCommand($participant->id, $accountId, $command->data);

        $inboxData = CreateInboxData::from(['label' => $command->data->name]);

        $inbox = yield $this->inboxes->createInboxCommand($inboxData, [
            $command->authenticatedActorId,
            $participant->id,
        ]);

        $subject = self::PROJECT_SUBJECT_PREFIX.$command->projectId;
        $workingFolder = $project->folderLocation();

        $run = yield new CreateDriverRunCommand(
            $participant->id,
            $subject,
            $command->tokenHash,
            $command->data->driver,
            $workingFolder,
            DriverRunType::Terminal,
        );

        $agent = new RecordReference(self::ACTOR_TYPE, $participant->id);
        $inboxReference = new RecordReference(self::INBOX_TYPE, $inbox->id);
        $runReference = new RecordReference(self::RUN_TYPE, $run->id);

        TerminalChat::create($actor, $project, $agent, $inboxReference, $runReference, $command->chat);

        yield new PublishAgentFilesCommand([$participant->id]);

        return $run;
    }

    /**
     * The account's id.
     */
    private static function idOf(Account $account): string
    {
        return $account->id;
    }
}
