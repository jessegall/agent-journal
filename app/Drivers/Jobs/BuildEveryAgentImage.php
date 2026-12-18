<?php

declare(strict_types=1);

namespace App\Drivers\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Sessions\ProgramImageResolver;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Builds the agent image of every account provider, so a first sign-in or a first turn finds its image ready.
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
     * A build runs once: the next update or install builds again.
     */
    public int $tries = 1;

    /**
     * Builds the image of each provider.
     */
    public function handle(AccountProviderRegistry $providers, ProgramImageResolver $images): void
    {
        foreach ($providers->all() as $provider) {
            $images->providerImage($provider);
        }
    }
}
