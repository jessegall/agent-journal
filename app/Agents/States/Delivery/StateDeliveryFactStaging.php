<?php

declare(strict_types=1);

namespace App\Agents\States\Delivery;

use App\Access\StateEvents\StateEventDispatch;
use App\Access\StateEvents\StateEventScope;
use App\Bus\Contracts\Events\FactStaging;
use App\States\Contracts\Events\Event;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Stages a state-delivered fact's dispatch with the audience its sibling's admission holds while its command runs, and
 * delivers it after the commit under that audience, the state delivery last; a fact no state observes goes out plainly, and
 * a sibling never borrows another's audience.
 *
 * @deprecated
 */
final readonly class StateDeliveryFactStaging implements FactStaging
{
    public function __construct(private Container $container, private StateEventScope $scope) {}

    public function stage(Event $event): object|null
    {
        $dispatcher = $this->dispatcher();

        if ($this->deliversToStates($dispatcher, $event::class)) {
            return $this->scope->capture($event);
        }

        return null;
    }

    public function deliver(Event $event, object|null $staged = null): void
    {
        $dispatcher = $this->dispatcher();

        if ($this->canDeliverStaged($dispatcher, $staged)) {
            $dispatcher->dispatchStaged($staged);

            return;
        }

        $dispatcher->dispatch($event);
    }

    /** @param class-string<Event> $event */
    private function deliversToStates(Dispatcher $dispatcher, string $event): bool
    {
        return $dispatcher instanceof StateEventDispatcher && $dispatcher->deliversToStates($event);
    }

    /**
     * @phpstan-assert-if-true =StateEventDispatcher $dispatcher
     * @phpstan-assert-if-true =StateEventDispatch $staged
     */
    private function canDeliverStaged(Dispatcher $dispatcher, object|null $staged = null): bool
    {
        return $dispatcher instanceof StateEventDispatcher && $staged instanceof StateEventDispatch;
    }

    /**
     * The dispatcher bound now, which a test's fake may have replaced since this staging was made.
     */
    private function dispatcher(): Dispatcher
    {
        return $this->container->make(Dispatcher::class);
    }
}
