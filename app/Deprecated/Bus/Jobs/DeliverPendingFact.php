<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Jobs;

use App\Deprecated\Bus\PendingFactDeliverer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Hands over the durable deliveries one commit wrote; one that fails waits for the due scan.
 *
 * @deprecated
 */
final class DeliverPendingFact implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $deliveryIds
     */
    public function __construct(public readonly array $deliveryIds) {}

    public function handle(PendingFactDeliverer $deliveries): void
    {
        $deliveries->deliver($this->deliveryIds);
    }
}
