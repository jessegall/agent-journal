<?php

declare(strict_types=1);

namespace App\Records\Commands\DeliverDueFacts;

use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Jobs\DeliverPendingFact;
use App\Bus\Results\AfterCommit;
use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Records\PendingFactDeliveryResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;

/**
 * Hands the due deliveries of the pass to the deliverer once the pass is saved; it claims each that is still due.
 */
final readonly class DeliverDueFactsHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>>  $deliveries
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(PendingFactDeliveryResolver::DUE_BATCH)]
        private PendingFactDeliveryResolver $deliveries,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     */
    public function handle(DeliverDueFactsCommand $command): Generator
    {
        $deliveries = $this->deliveries->resolve();

        if ($deliveries->isEmpty()) {
            return;
        }

        $deliveryIds = $deliveries->pluck('id')->all();

        yield $this->afterCommit(new DeliverPendingFact($deliveryIds));
    }
}
