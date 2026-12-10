<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Records\Models\PendingFactDelivery;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\Events\RecordedChange;
use App\Deprecated\Bus\DurableSubscriberRegistry;
use App\Deprecated\Bus\FactCodecRegistry;

/**
 * Writes each recorded change a durable listener takes into the pending deliveries, inside the transaction that raised
 * it, so the delivery commits and rolls back with the change. Keeps the ids it wrote.
 *
 * @deprecated
 */
final class PendingFactWriter
{
    /**
     * @var list<string>
     */
    private array $written = [];

    /**
     * The occurrences written for each subscriber in this unit, keyed by subscriber, fact type and occurrence.
     *
     * @var array<string, true>
     */
    private array $writtenOccurrences = [];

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
        $this->writtenOccurrences = [];

        return $written;
    }

    private function write(string $subscriber, RecordedChange $event): void
    {
        $codec = $this->codecs->forEvent($event);
        $fields = $codec->encode($event);
        $occurrence = $event->origin->occurrenceId;
        $factType = $codec->key();

        $occurrenceKey = implode('|', [$subscriber, $factType, $occurrence]);

        if (isset($this->writtenOccurrences[$occurrenceKey])) {
            return;
        }

        $this->writtenOccurrences[$occurrenceKey] = true;
        $delivery = PendingFactDelivery::create($subscriber, $factType, $codec->version(), $occurrence, $fields);
        $this->written[] = $delivery->id;
    }

    /** @phpstan-assert-if-true RecordedChange $event */
    private function isRecordedChange(Event $event): bool
    {
        return $event instanceof RecordedChange;
    }
}
