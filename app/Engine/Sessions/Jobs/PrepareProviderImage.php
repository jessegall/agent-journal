<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Sessions\Events\DriverImageBuildFailed;
use App\Engine\Sessions\Jobs\Middleware\ReturnWhileImageIsBuilt;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Throwable;

/**
 * Builds a provider's agent image ahead of the start that found it missing, once for every start that needs it.
 */
final class PrepareProviderImage implements Job, ShouldBeUnique, ShouldQueue
{
    /**
     * A build runs on an image worker, so it holds no ordinary job and no turn.
     */
    public string $connection = 'images';

    /**
     * A build is not tried again by the queue: the next start that misses the image requests it again.
     */
    public int $tries = 1;

    /**
     * The longest the build may take, downloads included.
     */
    public int $timeout = 1830;

    /**
     * How long a second request for the same provider joins the first.
     */
    public int $uniqueFor = 1860;

    public function __construct(public readonly string $providerKey) {}

    /**
     * One build at a time for a provider.
     */
    public function uniqueId(): string
    {
        return $this->providerKey;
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
     * Builds the provider's image, or holds it when another build published it first.
     */
    public function handle(AccountProviderRegistry $providers, DriverImageResolver $images): void
    {
        $images->providerImage($providers->of($this->providerKey));
    }

    /**
     * Says that the build failed, so no start goes on waiting for it.
     */
    public function failed(Throwable $error): void
    {
        app(Dispatcher::class)->dispatch(new DriverImageBuildFailed($this->providerKey, $error->getMessage()));
    }
}
