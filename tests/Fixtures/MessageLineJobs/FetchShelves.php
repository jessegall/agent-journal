<?php

declare(strict_types=1);

namespace Tests\Fixtures\MessageLineJobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\Factory;

/**
 * Picks its line as it is made.
 */
final class FetchShelves implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onConnection('long');
    }

    public function handle(Factory $http): void {}
}
