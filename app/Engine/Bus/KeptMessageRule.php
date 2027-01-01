<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Contracts\SelectiveListener;
use App\Engine\Domains\RequestContainerListener;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Closure;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Container;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Arr;

/**
 * Says which messages reach their receivers also when the journal stops right after the commit: a command, a job, and an
 * event somebody acts on. An event that only pages and other displays get is not kept: they are right again the next time
 * they are read.
 */
#[Singleton]
final class KeptMessageRule
{
    /**
     * For each event whether a listener always acts on it, or else the listeners that say themselves whether they do.
     *
     * @var array<class-string, bool|list<class-string<SelectiveListener>>>
     */
    private array $receivers = [];

    public function __construct(
        private readonly Dispatcher $events,
        private readonly ReflectorFactory $reflectors,
    ) {}

    /**
     * Whether a message of the class has to be kept until it was sent.
     *
     * @param  class-string<BusMessage>  $message
     * @param  list<class-string>  $passedBy  the listeners that do nothing with this one
     * @return bool
     */
    public function mustSurvive(string $message, array $passedBy = []): bool
    {
        if ($this->isDisplay($message)) {
            return false;
        }

        $isWork = array_any(
            [Command::class, Job::class, ShouldQueue::class],
            is_subclass_of($message, ?),
        );

        return $isWork || $this->isActedOn($message, $passedBy);
    }

    /**
     * Whether a listener does more with events of this class than show them.
     *
     * @param  class-string<BusMessage>  $event
     * @param  list<class-string>  $passedBy
     * @return bool
     */
    private function isActedOn(string $event, array $passedBy): bool
    {
        $receivers = $this->receivers[$event] ??= $this->receiversOf($event);

        if (is_bool($receivers)) {
            return $receivers;
        }

        return array_any(
            array_diff($receivers, $passedBy),
            static fn (string $listener): bool => Container::getInstance()->make($listener)->actsOn($event),
        );
    }

    /**
     * True when a listener of the event always acts on it, and else those that say for themselves whether they do.
     *
     * @param  class-string<BusMessage>  $event
     * @return bool|list<class-string<SelectiveListener>>
     */
    private function receiversOf(string $event): bool|array
    {
        $names = [$event, ...array_values(class_implements($event))];
        $registered = array_intersect_key($this->events->getRawListeners(), array_flip($names));
        $selective = [];

        foreach (array_merge(...array_values(array_map(Arr::wrap(...), $registered))) as $listener) {
            $class = self::classOf($listener);

            if (is_subclass_of($class, SelectiveListener::class)) {
                $selective[] = $class;
            } elseif (! $this->isDisplay($class)) {
                return true;
            }
        }

        return $selective;
    }

    /**
     * The class of a listener as it was registered; that of the closure for one that is no class.
     *
     * @param  mixed  $listener
     * @return class-string
     */
    private static function classOf(mixed $listener): string
    {
        $target = is_array($listener) ? $listener[0] : $listener;

        if ($target instanceof RequestContainerListener) {
            return $target->listener;
        }

        if (is_string($target) && class_exists($target)) {
            return $target;
        }

        return Closure::class;
    }

    /**
     * Whether the class only draws something.
     *
     * @param  class-string  $class
     * @return bool
     */
    private function isDisplay(string $class): bool
    {
        return $this->reflectors->make($class)->hasAttribute(DisplayOnly::class);
    }
}
