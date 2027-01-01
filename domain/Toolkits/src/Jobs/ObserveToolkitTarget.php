<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverImageBuildFailed;
use App\Engine\Sessions\Jobs\Middleware\ReturnWhileImageIsBuilt;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Images\BuildTargetResolver;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;
use Throwable;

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
     * Another worker may build the same image at this moment.
     *
     * @return list<class-string>
     */
    public function middleware(): array
    {
        return [ReturnWhileImageIsBuilt::class];
    }

    /**
     * Observes the target outside any transaction, then requests the build of the toolkits on it.
     */
    public function handle(BuildTargetResolver $targets, CommandBus $commands): void
    {
        $observation = $targets->observe($this->providerKey);

        $commands->dispatch(new RequestToolkitBuildCommand(
            $this->pins,
            $this->providerKey,
            isImageBuild: true,
            observation: new Some($observation),
        ));
    }

    /**
     * Says that the driver's image could not be made, so no start goes on waiting for the toolkits on it.
     */
    public function failed(Throwable $error): void
    {
        $container = Container::getInstance();
        $events = $container->make(Dispatcher::class);

        $events->dispatch(new DriverImageBuildFailed($this->providerKey, $error->getMessage()));

        $commands = $container->make(CommandBus::class);
        $reason = Str::before($error->getMessage(), "\n");

        $command = new RequestToolkitBuildCommand(
            $this->pins,
            $this->providerKey,
            observationFailure: new Some($reason),
        );

        $commands->dispatch($command);
    }
}
