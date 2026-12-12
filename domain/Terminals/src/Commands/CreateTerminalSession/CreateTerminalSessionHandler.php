<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\CreateTerminalSession;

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
use Domain\Core\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Projects\Models\Project;
use Generator;
use PhpOption\None;
use PhpOption\Option;

#[Handles(CreateTerminalSessionCommand::class)]
final readonly class CreateTerminalSessionHandler extends CommandHandler
{
    private const string PROJECT_SUBJECT_PREFIX = 'project:';

    /**
     * Creates the terminal's agent and its driver run in one transaction, and gives back the run.
     *
     * @return Generator<int, AtomicCommandBatch, DriverRunResource, DriverRunResource>
     */
    public function handle(CreateTerminalSessionCommand $command, Project $project): Generator
    {
        $local = Account::query()->localOf($command->authenticatedActorId, $command->provider)->option();

        return yield $this->atomic(self::stepsOf($command, $project, $local));
    }

    /**
     * Creates the user's local account when they have none, the agent's actor, the agent on that account, and the
     * driver run of that actor working in the project.
     *
     * @param  Option<Account>  $local
     * @return Generator<int, BusMessage, mixed, void>
     */
    private static function stepsOf(CreateTerminalSessionCommand $command, Project $project, Option $local): Generator
    {
        if ($local->isEmpty()) {
            $data = CreateLocalAccountData::from(['provider' => $command->provider]);

            yield new CreateLocalAccountCommand($command->localAccountId, $data);
        }

        $accountId = $local->map(self::idOf(...))->getOrElse($command->localAccountId);

        $participant = yield new CreateActorCommand();
        yield new CreateAgentCommand($participant->id, $accountId, $command->data, None::create());

        $subject = self::PROJECT_SUBJECT_PREFIX.$command->projectId;
        $workingFolder = Option::fromValue($project->folder, '');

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
