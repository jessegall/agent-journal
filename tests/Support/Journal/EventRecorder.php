<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Engine\Bus\Contracts\BusMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Testing\Fakes\EventFake;
use Override;

/**
 * A fake of the events that keeps each in the order they come, and lets them reach their listeners when asked to.
 */
final class EventRecorder extends EventFake
{
    /**
     * @var list<object>
     */
    private array $raised = [];

    private bool $runsListeners = false;

    /**
     * Puts a new recorder in the place of the events, over the real dispatcher.
     */
    public static function install(bool $runsListeners): self
    {
        $current = Event::getFacadeRoot();
        $real = $current instanceof self ? $current->dispatcher : $current;
        $recorder = new self($real);

        $recorder->runsListeners = $runsListeners;

        Event::swap($recorder);

        Model::setEventDispatcher($recorder);

        Cache::refreshEventDispatcher();

        return $recorder;
    }

    /**
     * The events so far, the first raised first. With listeners running, only those of the journal.
     *
     * @return list<object>
     */
    public function raised(): array
    {
        return $this->raised;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dispatch($event, $payload = [], $halt = false)
    {
        $isFrameworkOfModels = is_string($event) && str_starts_with($event, 'eloquent.');
        $isKept = $this->runsListeners ? $event instanceof BusMessage : ! $isFrameworkOfModels;

        if ($isKept) {
            $this->keep($event, func_get_args());
        }

        if ($isKept && ! $this->runsListeners) {
            return null;
        }

        return $this->dispatcher->dispatch($event, $payload, $halt);
    }

    /**
     * Keeps the event, also for the assertions of the fake itself.
     *
     * @param  object|string  $event
     * @param  list<mixed>  $arguments
     */
    private function keep(object|string $event, array $arguments): void
    {
        $name = is_object($event) ? $event::class : $event;

        $this->events[$name][] = $arguments;

        if (is_object($event)) {
            $this->raised[] = $event;
        }
    }
}
