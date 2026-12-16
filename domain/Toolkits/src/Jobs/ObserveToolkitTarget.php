<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Toolkits\BuildTargetResolver;
use Domain\Toolkits\Commands\ReconcileToolkitSelection\ReconcileToolkitSelectionCommand;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpOption\Some;

/**
 * Observes a driver's target from Docker for a profile whose selection waits for it, and reconciles the selection with
 * what was seen.
 */
final class ObserveToolkitTarget implements BusMessage, ShouldQueue
{
    public string $connection = 'images';

    public function __construct(
        public readonly string $profileId,
        public readonly string $providerKey,
    ) {}

    /**
     * Observes the target outside any transaction, then reconciles the profile's selection with it.
     */
    public function handle(BuildTargetResolver $targets, CommandBus $commands): void
    {
        $observation = $targets->observe($this->providerKey);

        $commands->dispatch(new ReconcileToolkitSelectionCommand($this->profileId, new Some($observation)));
    }
}
