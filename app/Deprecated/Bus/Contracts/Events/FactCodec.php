<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts\Events;

use App\Deprecated\States\Contracts\Events\RecordedChange;

/**
 * How a producer writes one kind of recorded change for a later delivery and reads it back: a stable key and version,
 * never a class name, and only the fields the change carries.
 *
 * @template TEvent of RecordedChange
 *
 * @deprecated
 */
interface FactCodec
{
    /**
     * @return class-string<TEvent>
     */
    public function eventClass(): string;

    /**
     * The stable name the delivery keeps instead of a class name, such as skills.read.
     */
    public function key(): string;

    /**
     * The version of the fields encode writes; decode reads every version a kept delivery may hold.
     */
    public function version(): int;

    /**
     * @param  TEvent  $event
     * @return array<string, mixed>
     */
    public function encode(RecordedChange $event): array;

    /**
     * @param  array<string, mixed>  $fields
     * @return TEvent
     */
    public function decode(array $fields, int $version): RecordedChange;
}
