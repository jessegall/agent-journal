<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\StartTerminalSession;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Projects\Models\Project;
use Generator;
use PhpOption\Option;

#[Handles(StartTerminalSessionCommand::class)]
final readonly class StartTerminalSessionHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents, private ActorsApi $actors) {}

    private const string PROJECT_SUBJECT_PREFIX = 'project:';

    /**
     * Creates the terminal's agent and its driver run in one transaction, and gives back the run.
     *
     * @param  StartTerminalSessionCommand  $command
     * @param  Project  $project
     * @return Generator<int, AtomicCommandBatch, DriverRunResource, DriverRunResource>
     */
    public function handle(StartTerminalSessionCommand $command, Project $project): Generator
    {
        $local = Account::query()->localOf($command->authenticatedActorId, $command->provider)->option();

        return yield $this->atomic($this->stepsOf($command, $project, $local));
    }

    /**
     * Creates the user's local account when they have none, the agent's actor, the agent on that account, and the
     * driver run of that actor working in the project.
     *
     * @param  StartTerminalSessionCommand  $command
     * @param  Project  $project
     * @param  Option<Account>  $local
     * @return Generator<int, BusMessage, mixed, void>
     */
    private function stepsOf(StartTerminalSessionCommand $command, Project $project, Option $local): Generator
    {
        if ($local->isEmpty()) {
            $data = CreateLocalAccountData::from(['provider' => $command->provider]);

            yield new CreateLocalAccountCommand($command->localAccountId, $data);
        }

        $accountId = $local->map(self::idOf(...))->getOrElse($command->localAccountId);

        $participant = yield $this->actors->createActorCommand();
        yield $this->agents->createAgentCommand($participant->id, $accountId, $command->data);

        $subject = self::PROJECT_SUBJECT_PREFIX.$command->projectId;
        $workingFolder = $project->folderLocation();

        yield new CreateDriverRunCommand(
            $participant->id,
            $subject,
            $command->tokenHash,
            $command->data->driver,
            $workingFolder,
            DriverRunType::Terminal,
        );
    }

    /**
     * The account's id.
     */
    private static function idOf(Account $account): string
    {
        return $account->id;
    }
}
