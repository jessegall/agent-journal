<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Commands\DeliverDueFacts;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Jobs\DeliverPendingFact;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Records\Models\PendingFactDelivery;
use App\Deprecated\Resolvers\Records\PendingFactDeliveryResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Records\Commands\DeliverDueFacts\DeliverDueFactsCommand;

/**
 * Hands the due deliveries of the pass to the deliverer once the pass is saved; it claims each that is still due.
 *
 * @deprecated
 */
final readonly class DeliverDueFactsHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>>  $deliveries
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private PendingFactDeliveryResolver $deliveries,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     */
    public function handle(DeliverDueFactsCommand $command): Generator
    {
        $deliveries = $this->deliveries->dueBatch($command->limit)->resolve();

        if ($deliveries->isEmpty()) {
            return;
        }

        $deliveryIds = $deliveries->pluck('id')->all();

        yield $this->afterCommit(new DeliverPendingFact($deliveryIds));
    }
}
