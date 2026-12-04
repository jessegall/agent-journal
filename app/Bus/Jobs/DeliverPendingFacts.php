<?php

declare(strict_types=1);

namespace App\Bus\Jobs;

use App\Bus\PendingFactDeliveries;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Hands over the durable deliveries one commit wrote; one that fails waits for the due scan.
 */
final class DeliverPendingFacts implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $deliveryIds
     */
    public function __construct(public readonly array $deliveryIds) {}

    public function handle(PendingFactDeliveries $deliveries): void
    {
        $deliveries->deliver($this->deliveryIds);
    }
}
