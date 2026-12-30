<?php

declare(strict_types=1);

namespace App\Drivers\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Sessions\Jobs\Middleware\ReturnWhileImageIsBuilt;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Builds each account provider's agent image that is missing or outdated, so a sign-in or first turn finds it ready.
 */
final class BuildEveryAgentImage implements BusMessage, ShouldQueue
{
    /**
     * The builds run on an image worker, so they hold no ordinary job and no turn.
     */
    public string $connection = 'images';

    /**
     * The queue the image workers read.
     */
    public string $queue = 'images';

    /**
     * An image build may take longer than the queue worker's own time limit.
     */
    public int $timeout = 1800;

    /**
     * A build that a restart of its worker cut off starts again.
     */
    public int $tries = 3;

    /**
     * One that fails by itself is not tried again: the next update or install builds anew.
     */
    public int $maxExceptions = 1;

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
     * Builds the image of each provider that has none; one that is there is only looked at.
     */
    public function handle(AccountProviderRegistry $providers, DriverImageResolver $images): void
    {
        foreach ($providers->all() as $provider) {
            if ($images->existingProviderImage($provider)->isEmpty()) {
                $images->providerImage($provider);
            }
        }
    }
}
