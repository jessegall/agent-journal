<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\DeleteUserInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use Domain\Instructions\Models\UserInstruction;

#[Handles(DeleteUserInstructionCommand::class)]
final readonly class DeleteUserInstructionHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Deletes a piece of instructions and keeps who removed it.
     */
    public function handle(Actor $actor, UserInstruction $instruction): void
    {
        $instruction->assertChangeableBy($actor);

        $removal = CreateRemovedTextCommand::ofKey($instruction->instructionKey());

        $instruction->delete();

        $this->commands->dispatch($removal);
    }
}
