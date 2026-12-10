<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\Events\DurableListener;
use App\Deprecated\Bus\Dtos\TransactionSetup;
use App\Deprecated\Bus\Exceptions\FactFieldsMissing;
use App\Deprecated\Records\Enums\FactDeliveryStatus;
use App\Deprecated\Records\Models\PendingFactDelivery;
use App\Deprecated\Resolvers\Records\PendingFactDeliveryResolver;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Throwable;
use App\Deprecated\Bus\Transaction;
use App\Deprecated\Bus\DurableSubscriberRegistry;
use App\Deprecated\Bus\FactCodecRegistry;
use App\Deprecated\Bus\JournalCommandDispatcher;

/**
 * Hands the recorded changes written for durable listeners to them after the commit: a delivery is claimed for a short
 * while, its listener's commands run as the journal itself, and it is closed as taken, or put back with a growing wait
 * until it fails for good. A listener no installed domain declares has its deliveries cancelled.
 *
 * @deprecated
 */
final readonly class PendingFactDeliverer
{
    /**
     * The name a durable listener's commands run under as the journal's own work.
     */
    private const string WORK = 'fact delivery';

    public function __construct(
        private Transaction $transaction,
        private DurableSubscriberRegistry $subscribers,
        private FactCodecRegistry $codecs,
        private JournalCommandDispatcher $journal,

    ) {}

    /**
     * Hands over the deliveries of the ids that are still due: a commit just wrote them, or the due scan found them.
     * One that fails waits for the next due scan.
     *
     * @param  string|list<string>  ...$ids
     */
    public function deliver(array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        if (! IdList::hasAny($flatIds)) {
            return;
        }

        $claimed = $this->transaction->run(fn () => $this->claim($flatIds), TransactionSetup::plain());
        array_map($this->handOver(...), $claimed);
    }

    /**
     * Locks the deliveries and claims each that is still due.
     *
     * @param  string|list<string>  ...$deliveryIds
     * @return list<PendingFactDelivery>
     */
    private function claim(array|string ...$deliveryIds): array
    {
        $flatDeliveryIds = IdList::flatten($deliveryIds);

        $deliveries = PendingFactDeliveryResolver::collection($flatDeliveryIds)->locked()->resolve();
        $due = $deliveries->filter->isDueAt(CarbonImmutable::now());

        foreach ($due as $delivery) {
            $delivery->claim();
        }

        return array_values($due->all());
    }

    private function handOver(PendingFactDelivery $delivery): void
    {
        $listener = $this->subscribers->listenerOf($delivery->subscriber);

        if ($listener === null) {
            $delivery->close(FactDeliveryStatus::Cancelled);

            return;
        }

        try {
            $this->take($listener, $delivery);
            $delivery->close(FactDeliveryStatus::Delivered);
        } catch (Throwable $failure) {
            report($failure);
            $delivery->retryAfter($failure);
        }
    }

    /**
     * The listener takes the change: each command it answers runs as the journal itself, as fact delivery.
     */
    private function take(DurableListener $listener, PendingFactDelivery $delivery): void
    {
        $fields = $delivery->fields ?? throw FactFieldsMissing::forDelivery($delivery->id);
        $values = $fields->values;
        $event = $this->codecs->forKey($delivery->fact_type)->decode($values, $delivery->fact_version);

        foreach ($listener->handle($event) as $command) {
            $this->journal->run(self::WORK, $command);
        }
    }
}
