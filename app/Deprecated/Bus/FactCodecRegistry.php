<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\Events\FactCodec;
use App\Deprecated\Bus\Exceptions\FactCodecMissing;
use App\Deprecated\States\Contracts\Events\RecordedChange;
use App\Deprecated\Support\Registry;
use Illuminate\Contracts\Container\Container;

/**
 * The codecs producers register for the recorded changes a durable listener may take, found by the change's class to
 * write one and by its key to read one back.
 *
 * @deprecated
 */
final class FactCodecRegistry
{
    /**
     * @var Registry<class-string<FactCodec<RecordedChange>>>
     */
    private Registry $byEvent;

    /**
     * @var Registry<class-string<FactCodec<RecordedChange>>>
     */
    private Registry $byKey;

    public function __construct(private readonly Container $container)
    {
        $this->byEvent = Registry::once(FactCodecMissing::forEvent(...), FactCodecMissing::repeated(...));
        $this->byKey = Registry::once(FactCodecMissing::forKey(...), FactCodecMissing::repeated(...));
    }

    /**
     * @template T of RecordedChange
     *
     * @param  class-string<FactCodec<T>>  $class
     */
    public function register(string $class): void
    {
        /**
         * A codec is only ever asked for the change it is registered for.
         *
         * @var class-string<FactCodec<RecordedChange>> $stored
         */
        $stored = $class;
        $codec = $this->container->make($stored);
        $this->byEvent->put($codec->eventClass(), $stored);
        $this->byKey->put($codec->key(), $stored);
    }

    /**
     * @return FactCodec<RecordedChange>
     *
     * @throws FactCodecMissing
     */
    public function forEvent(RecordedChange $event): FactCodec
    {
        return $this->container->make($this->byEvent->get($event::class));
    }

    /**
     * @return FactCodec<RecordedChange>
     *
     * @throws FactCodecMissing
     */
    public function forKey(string $key): FactCodec
    {
        return $this->container->make($this->byKey->get($key));
    }
}
