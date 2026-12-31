<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepAgentParent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Integrations\Models\AgentServiceLimit;
use Domain\Integrations\Support\AgentServiceLimitReader;

#[Handles(KeepAgentParentCommand::class)]
final readonly class KeepAgentParentHandler extends CommandHandler
{
    public function __construct(private AgentServiceLimitReader $limits) {}

    /**
     * Keeps the parent, unless one is kept already.
     */
    public function handle(KeepAgentParentCommand $command): bool
    {
        AgentServiceLimit::create($command->actorId, new Some($command->parentActorId));

        $this->limits->forget();

        return true;
    }
}
