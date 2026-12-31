<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ResumeWaitingDelivery;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;

/**
 * Tries again what waits for an agent in a chat, and gives whether anything waited there.
 *
 * @extends Command<bool>
 */
#[Atomic]
final readonly class ResumeWaitingDeliveryCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public string $agentActorId, public string $inboxId) {}
}
