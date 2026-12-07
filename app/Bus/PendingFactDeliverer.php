<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\Events\DurableListener;
use App\Bus\Dtos\TransactionSetup;
use App\Bus\Enums\CommandEntry;
use App\Bus\Exceptions\FactFieldsMissing;
use App\Records\Enums\FactDeliveryStatus;
use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Records\PendingFactDeliveryResolver;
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
     * The trusted entry a delivery's commands run under: an area grants it the policies those commands use.
     */
    public const string TRUSTED_ENTRY = 'fact delivery';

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
     * @param  list<string>  $ids
     */
    public function deliver(array $ids): void
    {
        if (! $this->hasRecordIds($ids)) {
            return;
        }

        $this->handOverClaimed($ids, count($ids));
    }

    /**
     * Hands over the deliveries that are due: new ones a commit could not hand over, retries, and claims that ran out.
     */
    public function deliverDue(int $limit): void
    {
        $this->handOverClaimed(null, $limit);
    }

    /**
     * @param  list<string>|null  $ids
     */
    private function handOverClaimed(array|null $ids, int $limit): void
    {
        $claimed = $this->transaction->run(fn () => $this->claim($ids, $limit), TransactionSetup::plain());

        array_map($this->handOver(...), $claimed);
    }

    /**
     * @param  list<string>|null  $ids
     * @return list<PendingFactDelivery>
     */
    private function claim(array|null $ids, int $limit): array
    {
        $due = $this->delivery->due($ids, $limit)->locked(ReadLock::SkipLocked)->resolve();

        foreach ($due as $delivery) {
            $delivery->claim();
        }

        return $due;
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
     * The listener takes the change: each command it answers runs as the journal itself, under the trusted entry.
     */
    private function take(DurableListener $listener, PendingFactDelivery $delivery): void
    {
        $fields = $delivery->fields ?? throw FactFieldsMissing::forDelivery($delivery->id);
        $values = $fields->values;
        $event = $this->codecs->forKey($delivery->fact_type)->decode($values, $delivery->fact_version);

        foreach ($listener->handle($event) as $command) {
            $this->journal->runAsJournal(CommandEntry::Application, self::TRUSTED_ENTRY, $command);
        }
    }

    /**
     * @param  array<array-key, mixed>  $ids
     *
     * @phpstan-assert-if-true !array{} $ids
     */
    private function hasRecordIds(array $ids): bool
    {
        return ! ($ids === []);
    }
}
