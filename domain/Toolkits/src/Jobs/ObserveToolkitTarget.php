<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Toolkits\Commands\ReconcileToolkitSelection\ReconcileToolkitSelectionCommand;
use Domain\Toolkits\Images\BuildTargetResolver;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Observes a driver's target from Docker for a profile whose selection waits for it, and reconciles the selection with
 * what was seen.
 */
final class ObserveToolkitTarget implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public string $connection = 'images';

    public int $uniqueFor = 1860;

    public function __construct(
        public readonly string $profileId,
        public readonly string $providerKey,
    ) {}

    /**
     * The profile and the driver, so every start that waits for the same image requests it once.
     */
    public function uniqueId(): string
    {
        return "{$this->profileId}:{$this->providerKey}";
    }

    /**
     * Observes the target outside any transaction, then reconciles the profile's selection with it.
     */
    public function handle(BuildTargetResolver $targets, CommandBus $commands): void
    {
        $observation = $targets->observe($this->providerKey);

        $commands->dispatch(new ReconcileToolkitSelectionCommand($this->profileId, new Some($observation)));
    }
}
