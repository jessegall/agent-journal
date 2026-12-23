<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Publishing\AgentFileInstaller;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Gives an agent that started the changes that were published by themselves while it did not run.
 */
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
