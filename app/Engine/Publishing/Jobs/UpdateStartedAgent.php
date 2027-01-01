<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Publishing\AgentFileInstaller;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Gives an agent that started, or that runs while the journal was updated, what changed since its files were written.
 */
#[Queue('copies'), Connection('copies')]
final class UpdateStartedAgent implements ShouldQueue
{
    public int $tries = 1;

    public function __construct(public readonly string $actorId) {}

    /**
     * Brings the agent's files up to date; an agent that is gone is left alone.
     */
    public function handle(ActorResolver $actors, AgentFileInstaller $installer): void
    {
        foreach ($actors->findActor($this->actorId) as $agent) {
            $installer->update($agent);
        }
    }
}
