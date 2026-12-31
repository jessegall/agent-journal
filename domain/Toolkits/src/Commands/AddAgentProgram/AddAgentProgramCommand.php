<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\AddAgentProgram;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Command;

/**
 * Gives an agent the image it has with a program of the catalogue added, as a user allowed, and builds it.
 *
 * @extends Command<null>
 */
#[Atomic]
final readonly class AddAgentProgramCommand extends Command
{
    public function __construct(
        public string $agentActorId,
        public string $program,
        public string $allowedByActorId,
    ) {}
}
