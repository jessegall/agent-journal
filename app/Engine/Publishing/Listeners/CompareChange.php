<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Listeners;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Publishing\Jobs\CompareEachPublication;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Queues the comparison of each agent's files with its version in use after a change of what agents get.
 */
final readonly class CompareChange
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * Queues the job, so the request that changed something does not wait for it.
     */
    public function handle(BusMessage $event): void
    {
        $this->jobs->dispatch(new CompareEachPublication());
    }
}
