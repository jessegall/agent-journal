<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordWorkMessage;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Dto\WorkWords;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\WorkMessageResource;

/**
 * Keeps what a child agent and its agent wrote each other; only what the journal sees of the two sends it.
 *
 * @extends Command<WorkMessageResource>
 */
#[InternalCommand]
final readonly class RecordWorkMessageCommand extends Command
{
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public WorkWords $words,
        public string $subject,
    ) {}
}
