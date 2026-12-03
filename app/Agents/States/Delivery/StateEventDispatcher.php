<?php

declare(strict_types=1);

namespace App\Agents\States\Delivery;

use App\Access\StateEvents\StateEventDispatch;
use App\Access\StateEvents\StateEventScope;
use App\Agents\States\EventDelivery\StateEventPayload;
use App\Bus\AvailableListener;
use App\Bus\Contracts\Events\AnsweredAtOnce;
use App\Bus\IsolatedListener;
use App\States\Contracts\Events\Event;
use App\Support\Reflection\Reflector;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Events\Dispatcher;
use stdClass;

/**
 * Carries an event's captured scope through Laravel's dispatch and transaction scheduling.
 */
final class StateEventDispatcher extends Dispatcher
{
    private readonly object $payloadKey;

    /**
     * @param  Closure(): StateEventScope  $scope
     */
    private function __construct(Container $container, private readonly Closure $scope)
    {
        parent::__construct($container);
        $this->payloadKey = new stdClass();
    }

    /**
     * Builds every class listener from this container from now on: Octane gives it the request's own on each request.
     */
    public function useContainer(Container $container): void
    {
        $this->container = $container;
    }

    /**
     * @param  Closure(): StateEventScope  $scope
     */
    public static function fromDispatcher(Dispatcher $dispatcher, Closure $scope): self
    {
        $wrapped = new self($dispatcher->container, $scope);
        $wrapped->listeners = $dispatcher->listeners;
        $wrapped->wildcards = $dispatcher->wildcards;
        $wrapped->setQueueResolver($dispatcher->queueResolver);
        $wrapped->setTransactionManagerResolver($dispatcher->transactionManagerResolver);

        return $wrapped;
    }

    /**
     * A journal fact dispatched inside a transaction, such as a command's, is received once it commits and never when it
     * rolls back, wherever it was dispatched from, as if it were marked ShouldDispatchAfterCommit; a question its
     * listeners answer at once, and anything that is no journal fact, reaches its listeners at once.
     */
    public function dispatch($event, $arguments = [], $halt = false)
    {
        if (! $event instanceof Event || ! $this->deliversToStates($event::class)) {
            return $this->send($event, $arguments, $halt);
        }

        if ($arguments instanceof StateEventPayload && $arguments->hasKey($this->payloadKey)) {
            return $this->send($event, $arguments, $halt);
        }

        $dispatch = ($this->scope)()->capture($event);

        return $this->send($event, new StateEventPayload($this->payloadKey, $dispatch), $halt);
    }

    /**
     * Dispatches a committed fact once under the dispatch staged for it while its command ran.
     */
    public function dispatchStaged(StateEventDispatch $dispatch): mixed
    {
        return parent::dispatch($dispatch->event, new StateEventPayload($this->payloadKey, $dispatch));
    }

    /**
     * Whether a state observes the event through the state delivery.
     */
    public function deliversToStates(string $event): bool
    {
        return $this->stateDeliveryPosition($event) !== null;
    }

    /**
     * @return array{string, array<array-key, mixed>}
     */
    protected function parseEventAndPayload($event, $eventArguments): array
    {
        [$name, $arguments] = parent::parseEventAndPayload($event, $eventArguments);

        if ($eventArguments instanceof StateEventPayload && $event === $eventArguments->dispatch->event) {
            $arguments[] = $this->awaitsCommit($eventArguments->dispatch->event)
                ? $eventArguments->scheduledAfterCommit()
                : $eventArguments;
        }

        return [
            $name,
            $arguments,
        ];
    }

    /**
     * @return mixed The first listener result when halting, otherwise the list of responses.
     */
    protected function invokeListeners($event, $arguments, $halt = false): mixed
    {
        if (! is_string($event) || ! $this->deliversToStates($event)) {
            return parent::invokeListeners($event, $arguments, $halt);
        }

        $scope = ($this->scope)();
        $captured = $arguments[1] ?? null;

        if (! $captured instanceof StateEventPayload || ! $captured->hasKey($this->payloadKey)) {
            return $scope->deliverWithoutScope(fn () => parent::invokeListeners($event, $arguments, $halt));
        }

        $dispatch = $captured->dispatch;

        return $scope->deliver($dispatch, fn () => parent::invokeListeners($event, [$dispatch->event], $halt));
    }

    /**
     * Runs each listener of a journal fact isolated, the closures registered here too, so a failure is reported as that
     * listener's own and never stops the listeners after it; the state delivery reports its own.
     *
     * @return list<Closure>
     */
    protected function prepareListeners(string $eventName): array
    {
        $listeners = [];

        foreach ($this->registeredListeners($eventName) as $listener) {
            $listeners[] = $this->makeListener($this->isolated($eventName, $listener));
        }

        return $listeners;
    }

    /**
     * The listeners registered for the event, in order: Laravel keeps an event's listeners in a list, though the type
     * it declares for its property also admits one listener alone.
     *
     * @return list<mixed>
     */
    private function registeredListeners(string $eventName): array
    {
        $registered = $this->listeners[$eventName] ?? [];

        if (is_array($registered)) {
            return array_values($registered);
        }

        return [$registered];
    }

    /**
     * The listener as it runs for the event: wrapped in isolation when the event is a journal fact and nothing has
     * wrapped it yet, such as a closure.
     */
    private function isolated(string $eventName, mixed $listener): mixed
    {
        // The state delivery reports its own after-commit failures and leaves a failure received at once to its caller.
        if ($listener === StateEventDelivery::LISTENER || ! IsolatedListener::isolates($eventName)) {
            return $listener;
        }

        if (is_string($listener) || $listener instanceof Closure || $listener instanceof AvailableListener) {
            return new IsolatedListener($eventName, $listener);
        }

        if (self::isClassMethodPair($listener)) {
            return new IsolatedListener($eventName, $listener);
        }

        return $listener;
    }

    /**
     * Whether the listener is registered as a class and the name of its method, as Laravel's listen() takes one.
     *
     * @phpstan-assert-if-true array{class-string, string} $listener
     */
    private static function isClassMethodPair(mixed $listener): bool
    {
        return is_array($listener) && array_is_list($listener) && count($listener) === 2
            && is_string($listener[0]) && Reflector::exists($listener[0]) && Reflector::of($listener[0])->isClass() && is_string($listener[1]);
    }

    /**
     * @return list<Closure>
     */
    public function getListeners($eventName): array
    {
        $listeners = array_values(parent::getListeners($eventName));
        $deliveryPosition = $this->stateDeliveryPosition($eventName);

        if ($deliveryPosition === null) {
            return $listeners;
        }

        $last = array_splice($listeners, $deliveryPosition, 1);

        return [
            ...$listeners,
            ...$last,
        ];
    }

    private function awaitsCommit(Event $event): bool
    {
        if (! $this->isHeldFact($event, false)) {
            return false;
        }

        $manager = $this->resolveTransactionManager();

        return $manager !== null && $manager->callbackApplicableTransactions()->isNotEmpty();
    }

    /**
     * Hands the dispatch to Laravel, deferring a journal fact's listeners to the commit the way Laravel defers an
     * event marked ShouldDispatchAfterCommit; with no transaction open they run at once.
     */
    private function send(object|string $event, mixed $payload, bool $halt): mixed
    {
        if (! $this->isHeldFact($event, $halt) || $event instanceof ShouldDispatchAfterCommit) {
            return parent::dispatch($event, $payload, $halt);
        }

        $transactions = $this->resolveTransactionManager();

        if ($transactions === null) {
            return parent::dispatch($event, $payload, $halt);
        }

        [$name, $parsed] = $this->parseEventAndPayload($event, $payload);
        $transactions->addCallback(fn () => $this->invokeListeners($name, $parsed, $halt));

        return null;
    }

    /**
     * Whether the dispatch is a journal fact that waits for the commit: no question answered at once, and no halting
     * dispatch, whose caller waits for the first answer.
     */
    private function isHeldFact(object|string $event, bool $halt): bool
    {
        return $event instanceof Event && ! $event instanceof AnsweredAtOnce && ! $halt;
    }

    private function stateDeliveryPosition(string $event): int|null
    {
        $listeners = $this->listeners[$event] ?? [];

        if (! is_array($listeners)) {
            return null;
        }

        $position = array_search(StateEventDelivery::LISTENER, $listeners, true);

        if (is_int($position)) {
            return $position;
        }

        return null;
    }
}
