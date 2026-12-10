<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Domains\DomainEntry;
use App\Deprecated\States\Contracts\Events\Event;
use App\Engine\Reflection\Reflector;

/**
 * One call that raises or listens to an event: the call as written, what it passes, and whether a string there is surely an
 * event.
 */
final readonly class EventCall
{
    /**
     * @param  string  $event  the written name, the resolved class, or the code passed as the event
     * @param  string|null  $eventClass  the class of the event passed, where the code shows it
     * @param  string|null  $eventMethod  the method whose returned value is passed, where it is one
     * @param  string  $site  the class and method the call stands in, Class::method
     */
    public function __construct(
        public string $file,
        public int $line,
        public string $call,
        public bool $raises,
        public bool $takesOnlyEvents,
        public EventArgument $argument,
        public string $event,
        public string|null $eventClass = null,
        public string|null $eventMethod = null,
        public string $site = '',
    ) {}

    /**
     * A string named as the event where only an event can stand: listen, the event() function or the Event facade.
     */
    public function isEventNamedByString(): bool
    {
        return $this->takesOnlyEvents && $this->argument->isWrittenName() && ! $this->isModelLifecycle();
    }

    /**
     * One of Laravel's model lifecycle strings, such as 'eloquent.retrieved: *': a framework hook, not an event of
     * the project.
     */
    private function isModelLifecycle(): bool
    {
        return str_starts_with($this->event, 'eloquent.');
    }

    /**
     * A listener registered by hand instead of through a typed listener in a Listeners folder: an event class of the
     * project, a wildcard, a subscriber or a provider property. Framework lifecycle strings such as
     * 'eloquent.booted: X' and framework events are not the project's, so they pass.
     */
    public function registersListenerByHand(ProjectRootList $roots): bool
    {
        if ($this->raises) {
            return false;
        }

        return match ($this->argument) {
            EventArgument::ClassName => $roots->startsWithProjectNamespace($this->event),
            EventArgument::String => str_contains($this->event, '*') && ! $this->isModelLifecycle(),
            EventArgument::Other => in_array(
                $this->call,
                ['subscribe(Dispatcher)', '$listen', '$subscribe'],
                true,
            ) || str_ends_with($this->call, 'subscribe()'),
            EventArgument::StringList, EventArgument::ListenerParameter => false,
        };
    }

    /**
     * A listener passing the event it received to a raise, such as event($event) in handle(TaskClosed $event).
     */
    public function raisesReceivedEvent(): bool
    {
        return $this->raises && $this->argument === EventArgument::ListenerParameter;
    }

    /**
     * Whether this call raises an event named by its class, such as Event::dispatch(TaskClosed::class).
     */
    public function raisesClassEvent(): bool
    {
        return $this->raises && $this->argument === EventArgument::ClassName;
    }

    /**
     * A raise of an event of that domain named by its class.
     */
    public function raisesClassEventOf(DomainEntry $owner): bool
    {
        return $this->raisesClassEvent() && $owner->ownsName($this->event) && self::namesConcreteEvent($this->event);
    }

    public static function namesConcreteEvent(string $name): bool
    {
        return Reflector::find(ltrim($name, '\\'))
            ->filter(fn (Reflector $type) => $type->isSubclassOf(Event::class) && $type->isInstantiable())
            ->isDefined();
    }
}
