<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\CreateTerminalSession;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Agents\Commands\CreateAgent\CreateAgentCommand;
use Generator;
use PhpOption\None;

#[Handles(CreateTerminalSessionCommand::class)]
final readonly class CreateTerminalSessionHandler extends CommandHandler
{
    private const string PROJECT_SUBJECT_PREFIX = 'project:';

    /**
     * Creates the terminal's agent and its driver run in one transaction, and gives back the run.
     *
     * @return Generator<int, AtomicCommandBatch, DriverRunResource, DriverRunResource>
     */
    public function handle(CreateTerminalSessionCommand $command): Generator
    {
        return yield $this->atomic(self::stepsOf($command));
    }

    /**
     * Creates the agent's actor, the agent, and the driver run of that actor working in the project.
     *
     * @return Generator<int, BusMessage, mixed, void>
     */
    private static function stepsOf(CreateTerminalSessionCommand $command): Generator
    {
        $participant = yield new CreateActorCommand($command->actorId);
        $none = None::create();
        yield new CreateAgentCommand($command->actorId, $participant->id, $command->data, $none, $none);
        $subject = self::PROJECT_SUBJECT_PREFIX.$command->projectId;

        yield new CreateDriverRunCommand($participant->id, $subject, $command->tokenHash, $command->data->driver);
    }
}
