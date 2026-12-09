<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\Events\DurableListener;
use App\Bus\Dtos\TransactionSetup;
use App\Bus\Exceptions\FactFieldsMissing;
use App\Records\Enums\FactDeliveryStatus;
use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Records\PendingFactDeliveryResolver;
use App\Support\IdList;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Enums\ReadLock;
use Throwable;

/**
 * Hands the recorded changes written for durable listeners to them after the commit: a delivery is claimed for a short
 * while, its listener's commands run as the journal itself, and it is closed as taken, or put back with a growing wait
 * until it fails for good. A listener no installed domain declares has its deliveries cancelled.
 */
final readonly class PendingFactDeliverer
{
    /**
     * The name a durable listener's commands run under as the journal's own work.
     */
    private const string WORK = 'fact delivery';

    /**
     * @param  PendingFactDeliveryResolver<PendingFactDelivery>  $delivery
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock(ReadLock::SkipLocked)]
        private PendingFactDeliveryResolver $delivery,

        // ----------[ Dependencies ]----------

        private Transaction $transaction,
        private DurableSubscriberRegistry $subscribers,
        private FactCodecRegistry $codecs,
        private JournalCommandDispatcher $journal,

    ) {}

    /**
     * Hands over the deliveries a commit just wrote; one that fails waits for the due scan.
     *
     * @param  string|list<string>  ...$ids
     */
    public function deliver(array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        if (! IdList::hasAny($flatIds)) {
            return;
        }

        $due = $this->delivery->dueAmong(count($flatIds), $flatIds);

        $this->handOverDue($due);
    }

    /**
     * Hands over the deliveries that are due: new ones a commit could not hand over, retries, and claims that ran out.
     */
    public function deliverDue(int $limit): void
    {
        $due = $this->delivery->due($limit);

        $this->handOverDue($due);
    }

    /**
     * Claims the due deliveries in a transaction of their own, then hands each over.
     *
     * @param  PendingFactDeliveryResolver<list<PendingFactDelivery>>  $due
     */
    private function handOverDue(PendingFactDeliveryResolver $due): void
    {
        $claimed = $this->transaction->run(fn () => $this->claim($due), TransactionSetup::plain());

        array_map($this->handOver(...), $claimed);
    }

    /**
     * @param  PendingFactDeliveryResolver<list<PendingFactDelivery>>  $due
     * @return list<PendingFactDelivery>
     */
    private function claim(PendingFactDeliveryResolver $due): array
    {
        $deliveries = $due->locked(ReadLock::SkipLocked)->resolve();

        foreach ($deliveries as $delivery) {
            $delivery->claim();
        }

        return $deliveries;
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
