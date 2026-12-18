<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Images\BuildTargetResolver;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Observes a driver's target from Docker for toolkits whose build waits for it, and requests the build on what was
 * seen.
 */
final class ObserveToolkitTarget implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public string $connection = 'images';

    public int $uniqueFor = 1860;

    /**
     * @param  list<string>  $pins
     * @param  string  $providerKey
     */
    public function __construct(
        public readonly array $pins,
        public readonly string $providerKey,
    ) {}

    /**
     * The toolkits and the driver, so every start that waits for the same image requests it once.
     */
    public function uniqueId(): string
    {
        $pinsDigest = md5(implode(',', $this->pins));

        return "{$pinsDigest}:{$this->providerKey}";
    }

    /**
     * Observes the target outside any transaction, then requests the build of the toolkits on it.
     */
    public function handle(BuildTargetResolver $targets, CommandBus $commands): void
    {
        $observation = $targets->observe($this->providerKey);

        $commands->dispatch(new RequestToolkitBuildCommand($this->pins, $this->providerKey, new Some($observation)));
    }
}
