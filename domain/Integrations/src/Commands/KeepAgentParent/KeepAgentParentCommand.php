<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepAgentParent;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Keeps the parent of an agent, so the list of the parent holds for it also once the parent is deleted.
 *
 * @extends Command<bool>
 */
#[InternalCommand]
final readonly class KeepAgentParentCommand extends Command
{
    public function __construct(public string $actorId, public string $parentActorId) {}
}
