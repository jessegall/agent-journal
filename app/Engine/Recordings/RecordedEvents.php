<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\MessageRecorder;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Traits\ForwardsCalls;
use Override;

/**
 * Stands before Laravel's events while a recording runs, and hands each event of the journal to the recorder first.
 *
 * A listener for every event would come after the others, and so after what they raised.
 *
 * @mixin \Illuminate\Events\Dispatcher
 */
final readonly class RecordedEvents implements Dispatcher
{
    use ForwardsCalls;

    public function __construct(private Dispatcher $events) {}

    /**
     * Any other method of the events themselves.
     *
     * @param  string  $method
     * @param  array<int, mixed>  $parameters
     * @return mixed
     */
    public function __call(string $method, array $parameters): mixed
    {
        return $this->forwardCallTo($this->events, $method, $parameters);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dispatch($event, $payload = [], $halt = false)
    {
        if (! $event instanceof BusMessage) {
            return $this->events->dispatch($event, $payload, $halt);
        }

        // This object outlives a request of the server, and the recorder does not.
        $recorder = Container::getInstance()->make(MessageRecorder::class);

        return $recorder->during($event, fn (): mixed => $this->events->dispatch($event, $payload, $halt));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function until($event, $payload = [])
    {
        return $this->dispatch($event, $payload, true);
    }

    /**
     * {@inheritDoc}
     *
     * @param  \Closure|string|array<array-key, mixed>  $events
     * @param  \Closure|string|array<array-key, mixed>|null  $listener
     * @return void
     */
    #[Override]
    public function listen($events, $listener = null)
    {
        $this->events->listen($events, $listener);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasListeners($eventName)
    {
        return $this->events->hasListeners($eventName);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subscribe($subscriber)
    {
        $this->events->subscribe($subscriber);
    }

    /**
     * {@inheritDoc}
     *
     * @param  string  $event
     * @param  array<array-key, mixed>  $payload
     * @return void
     */
    #[Override]
    public function push($event, $payload = [])
    {
        $this->events->push($event, $payload);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function flush($event)
    {
        $this->events->flush($event);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forget($event)
    {
        $this->events->forget($event);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forgetPushed()
    {
        $this->events->forgetPushed();
    }
}
