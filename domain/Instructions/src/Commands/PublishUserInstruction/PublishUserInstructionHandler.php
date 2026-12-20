<?php

declare(strict_types=1);

namespace Domain\Instructions\Commands\PublishUserInstruction;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Instructions\Models\UserInstruction;

#[Handles(PublishUserInstructionCommand::class)]
final readonly class PublishUserInstructionHandler extends CommandHandler
{
    /**
     * Publishes the draft.
     */
    public function handle(UserInstruction $instruction): UserInstruction
    {
        $instruction->publish();

        return $instruction;
    }
}
