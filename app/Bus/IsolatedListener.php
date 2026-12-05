<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\Events\RepliedAtOnce;
use App\Bus\Dtos\ListenerRun;
use App\Bus\Exceptions\CommittedFactListenerFailed;
use App\States\Contracts\Events\Event;
use App\Support\Reflection\Reflector;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Throwable;

/**
 * Runs one listener of a committed fact apart from the others: its failure is handed to the publication and
 * reported, retried when the listener is marked for it, and never thrown to the caller or to the listeners after it.
 */
final readonly class IsolatedListener
{
    /**
     * @param  string|array{class-string, string}|AvailableListener|Closure  $listener  the listener as it was
     *                                                                                  registered: a Class@method name, a class and method pair, gated by its domain, or a closure
     */
    public function __construct(public string $event, public string|array|AvailableListener|Closure $listener) {}

    /**
     * Whether the event's listeners run isolated: every journal fact, but not a question its listeners answer at once,
     * whose failure belongs to the one who asks, nor an event of the framework.
     */
    public static function isolates(string $event): bool
    {
        if (! Reflector::exists($event)) {
            return false;
        }

        $type = Reflector::of($event);

        return $type->isSubclassOf(Event::class) && ! $type->isSubclassOf(RepliedAtOnce::class);
    }

    public function __invoke(mixed ...$eventArguments): mixed
    {
        $container = Container::getInstance();

        try {
            if ($this->listener instanceof AvailableListener || $this->listener instanceof Closure) {
                return ($this->listener)(...$eventArguments);
            }

            return $container->make(Dispatcher::class)->makeListener($this->listener)('', $eventArguments);
        } catch (Throwable $failure) {
            $listener = $this->listenerName();
            $event = $eventArguments[0] ?? null;
            $run = $this->run($event, $listener);

            $container->make(Publication::class)->fail(
                CommittedFactListenerFailed::of($this->event, $listener, $failure, $run),
            );

            return null;
        }
    }

    /**
     * The listener as a failure names it: its Class@method, or a closure by the file and line it is written on.
     */
    public function listenerName(): string
    {
        if ($this->listener instanceof AvailableListener) {
            return $this->listener->listener;
        }

        if ($this->listener instanceof Closure) {
            return 'Closure at '.Reflector::locationOf($this->listener);
        }

        if (is_array($this->listener)) {
            return implode('@', $this->listener);
        }

        return $this->listener;
    }

    private function run(mixed $event, string $listener): ListenerRun|null
    {
        if (! is_object($event)) {
            return null;
        }

        return new ListenerRun($listener, $event);
    }
}
