<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Contracts\Events\RepliedAtOnce;
use App\Deprecated\Bus\Dtos\ListenerRun;
use App\Deprecated\Bus\Exceptions\CommittedFactListenerFailed;
use App\Deprecated\Bus\Results\ResultFrameFactory;
use App\Deprecated\States\Contracts\Events\Event;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverContextStack;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;
use PhpOption\Option;
use Throwable;
use App\Deprecated\Bus\AvailableListener;
use App\Deprecated\Bus\Publication;

/**
 * Runs one listener of a committed fact apart from the others: its failure is handed to the publication and
 * reported, retried when the listener is marked for it, and never thrown to the caller or to the listeners after it.
 *
 * @deprecated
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
            $returned = $this->runListener($container, ...$eventArguments);

            return $container->make(ResultFrameFactory::class)->driveScoped(static fn (): mixed => $returned);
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
     * Runs the listener and answers what it returned: a generator of the facts and commands it yields is driven by the
     * caller.
     */
    private function runListener(Container $container, mixed ...$eventArguments): mixed
    {
        if ($this->readsThroughResolvers()) {
            return $this->runWithReaders($container, ...$eventArguments);
        }

        if ($this->hasCallableListener()) {
            return ($this->listener)(...$eventArguments);
        }

        return $container->make(Dispatcher::class)->makeListener($this->listener)('', $eventArguments);
    }

    /**
     * Whether the listener is a class built with resolvers and run at once: its scopes read the event.
     */
    private function readsThroughResolvers(): bool
    {
        if ($this->hasDirectListener()) {
            return false;
        }

        if ($this->hasUnavailableListener()) {
            return false;
        }

        $type = $this->listenerType();

        return $type->isDefined()
            && ! $type->get()->implements(ShouldQueue::class)
            && ResolverFactory::hasReaders($type->get()->name());
    }

    /**
     * Builds the listener with its readers in the event's context and runs it there.
     */
    private function runWithReaders(Container $container, mixed ...$eventArguments): mixed
    {
        $signedIn = $container->make(CurrentActor::class);
        $context = ResolverContext::signedIn($signedIn, ['event' => $eventArguments[0]]);
        $contexts = $container->make(ResolverContextStack::class);

        return $contexts->within($context, fn (): mixed => $this->runIn($context, ...$eventArguments));
    }

    private function runIn(ResolverContext $context, mixed ...$eventArguments): mixed
    {
        $owner = ResolverFactory::build($this->listenerType()->get()->name(), $context);

        return $owner->{$this->listenerMethod()}(...$eventArguments);
    }

    /**
     * The listener's class, none when its name is no class.
     *
     * @return Option<Reflector<object>>
     */
    private function listenerType(): Option
    {
        $named = Str::before($this->listenerName(), '@');

        return Reflector::find($named);
    }

    private function listenerMethod(): string
    {
        $method = Str::after($this->listenerName(), '@');

        if ($this->isListenerMethod($method)) {
            return 'handle';
        }

        return $method;
    }

    /**
     * The listener as a failure names it: its Class@method, or a closure by the file and line it is written on.
     */
    public function listenerName(): string
    {
        if ($this->isAvailableListener()) {
            return $this->listener->listener;
        }

        if ($this->isClosure()) {
            return 'Closure at '.Reflector::locationOf($this->listener);
        }

        if ($this->isListenerArray()) {
            return implode('@', $this->listener);
        }

        return $this->listener;
    }

    private function run(mixed $event, string $listener): ListenerRun|null
    {
        if (! $this->isEventObject($event)) {
            return null;
        }

        return new ListenerRun($listener, $event);
    }

    /** @phpstan-assert-if-true AvailableListener $this->listener */
    private function isAvailableListener(): bool
    {
        return $this->listener instanceof AvailableListener;
    }

    /**
     * @phpstan-assert-if-true Closure $this->listener
     *
     * @phpstan-assert-if-false !\Closure $this->listener
     */
    private function isClosure(): bool
    {
        return $this->listener instanceof Closure;
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $this->listener */
    private function isListenerArray(): bool
    {
        return is_array($this->listener);
    }

    /** @phpstan-assert-if-true object $event */
    private function isEventObject(mixed $event): bool
    {
        return is_object($event);
    }

    private function isListenerMethod(string $method): bool
    {
        return $method === $this->listenerName();
    }

    /** @phpstan-assert-if-true AvailableListener|Closure $this->listener */
    private function hasCallableListener(): bool
    {
        return $this->listener instanceof AvailableListener || $this->listener instanceof Closure;
    }

    /** @phpstan-assert-if-false !=\Closure $this->listener */
    private function hasDirectListener(): bool
    {
        return $this->listener instanceof Closure || is_array($this->listener);
    }

    /** @phpstan-assert-if-true =\App\Bus\AvailableListener $this->listener */
    private function hasUnavailableListener(): bool
    {
        return $this->listener instanceof AvailableListener && ! $this->listener->isAvailable();
    }
}
