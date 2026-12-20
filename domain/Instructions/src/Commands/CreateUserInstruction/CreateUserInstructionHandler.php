<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\CreateUserInstruction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Models\UserInstruction;

#[Handles(CreateUserInstructionCommand::class)]
final readonly class CreateUserInstructionHandler extends CommandHandler
{
    /**
     * Creates and gives back a piece of instructions every agent reads.
     */
    public function handle(Actor $actor, CreateUserInstructionData $data): UserInstruction
    {
        return UserInstruction::create($actor, $data);
    }
}
