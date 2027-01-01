<?php

declare(strict_types=1);

namespace Tests\Fixtures\MessageLineJobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\Factory;

/**
 * Sends an HTTP request on the line that delivers messages.
 */
final class OrderShelves implements ShouldQueue
{
    public function handle(Factory $http): void {}
}
