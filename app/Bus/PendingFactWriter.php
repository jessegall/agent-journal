<?php

declare(strict_types=1);

namespace App\Bus;

use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Records\PendingFactDeliveryResolver;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Events\RecordedChange;

/**
 * Writes each recorded change a durable listener takes into the pending deliveries, inside the transaction that raised
 * it, so the delivery commits and rolls back with the change. Keeps the ids it wrote.
 */
final class PendingFactWriter
{
    /**
     * @var list<string>
     */
    private array $written = [];

    public function __construct(
        private readonly DurableSubscriberRegistry $subscribers,
        private readonly FactCodecRegistry $codecs,
    ) {}

    public function record(Event $event): void
    {
        if (! $this->isRecordedChange($event)) {
            return;
        }

        foreach ($this->subscribers->keysTaking($event) as $key) {
            $this->write($key, $event);
        }
    }

    /**
     * The deliveries written since the last take, for the commit to hand over at once.
     *
     * @return list<string>
     */
    public function takeWritten(): array
    {
        $written = $this->written;
        $this->written = [];

        return $written;
    }

    private function write(string $subscriber, RecordedChange $event): void
    {
        $codec = $this->codecs->forEvent($event);
        $fields = $codec->encode($event);
        $occurrence = $event->origin->occurrenceId;
        $factType = $codec->key();

        if (PendingFactDeliveryResolver::ofOccurrence($subscriber, $factType, $occurrence)->optional()->exists()) {
            return;
        }

        $delivery = PendingFactDelivery::create($subscriber, $factType, $codec->version(), $occurrence, $fields);
        $this->written[] = $delivery->id;
    }

    /** @phpstan-assert-if-true RecordedChange $event */
    private function isRecordedChange(Event $event): bool
    {
        return $event instanceof RecordedChange;
    }
}
