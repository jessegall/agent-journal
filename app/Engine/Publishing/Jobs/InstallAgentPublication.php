<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use ErrorException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Delivers the newest files to an agent: the version is written beside the earlier ones and put in use, and a failure is
 * recorded while the agent keeps the version it used.
 */
#[Queue('copies'), Connection('copies')]
final class InstallAgentPublication implements BusMessage, ShouldQueue
{
    public int $tries = 1;

    public function __construct(
        public readonly string $actorId,
        public readonly int $requestNumber,
        public readonly PublicationMode $mode = PublicationMode::ByHand,
    ) {}

    /**
     * Installs the agent's files; an agent that is gone is left alone.
     */
    public function handle(ActorResolver $actors, AgentFileInstaller $installer): void
    {
        foreach ($actors->findActor($this->actorId) as $actor) {
            try {
                $installer->install($actor, $this->requestNumber, $this->mode);
            } catch (PublicationRefused|ErrorException $failure) {
                $installer->recordFailure($this->actorId, $this->requestNumber, $failure);
            }
        }
    }
}
