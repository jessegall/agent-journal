<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\States\Engine\Enums\ListenerLane;
use PhpOption\Option;
use App\Deprecated\Bus\AvailableListener;

/**
 * Every event listener, by event and by lane, each a Class@method name or an invokable that gates it by its domain's
 * availability, built once at boot. The after-commit lane is what Laravel's dispatcher registers; the command's
 * transaction runs the in-command-transaction lane, in the order of the listeners' full names.
 *
 * @deprecated
 */
final readonly class ListenerRegistry
{
    /**
     * @param  array<string, list<string|AvailableListener>>  $inCommandTransaction
     * @param  array<string, list<string|AvailableListener>>  $afterCommit
     * @param  array<string, list<string|AvailableListener>>  $durable  the listeners a fact is written for, by event
     */
    public function __construct(
        private array $inCommandTransaction = [],
        private array $afterCommit = [],
        private array $durable = [],
    ) {}

    /**
     * The event's listeners of the lane, in their order; none when the lane holds none for it.
     *
     * @return list<string|callable(object): mixed>
     */
    public function listenersOf(string $event, ListenerLane $lane): array
    {
        return Option::fromArraysValue($this->byEvent($lane), $event)->getOrElse([]);
    }

    /**
     * The event's listeners of the lane whose domain is on now, each as the event map names it, in their order.
     *
     * @return list<string|callable(object): mixed>
     */
    public function availableListenersOf(string $event, ListenerLane $lane): array
    {
        $available = array_filter($this->listenersOf($event, $lane), self::isOn(...));

        $names = array_map(self::nameOf(...), $available);

        return array_values($names);
    }

    /**
     * Every listener of the lane, by event.
     *
     * @return array<string, list<string|AvailableListener>>
     */
    public function byEvent(ListenerLane $lane): array
    {
        return match ($lane) {
            ListenerLane::InCommandTransaction => $this->inCommandTransaction,
            ListenerLane::AfterCommit => $this->afterCommit,
            ListenerLane::Durable => $this->durable,
        };
    }

    /**
     * Whether the listener runs now: a domain's listener only while its domain is on.
     */
    private static function isOn(mixed $registered): bool
    {
        return ! $registered instanceof AvailableListener || $registered->isAvailable();
    }

    /**
     * @return string|callable(object): mixed
     */
    private static function nameOf(mixed $registered): mixed
    {
        if (self::isAvailableListener($registered)) {
            return $registered->listener;
        }

        return $registered;
    }

    /** @phpstan-assert-if-true AvailableListener $registered */
    private static function isAvailableListener(mixed $registered): bool
    {
        return $registered instanceof AvailableListener;
    }
}
