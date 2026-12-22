<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Reflection\ReflectorFactory;
use App\Engine\Sessions\Events\HookCalled;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * Holds the display-only listeners of the hook calls of a request that answers first, as a hook whose driver waits, and
 * runs them in the order they were raised once the answer went out.
 */
#[Scoped]
final class DeferredDisplays
{
    private bool $isDeferring = false;

    /**
     * @var list<Closure(): void>
     */
    private array $held = [];

    public function __construct(private readonly ReflectorFactory $reflectors) {}

    /**
     * Holds display-only listeners from now until the held ones run.
     */
    public function deferFromNow(): void
    {
        $this->isDeferring = true;
    }

    /**
     * Whether the listener waits until the answer went out: one that only draws a hook call. Display listeners of other
     * events may read what the request keeps only while it is handled, so they run at once.
     *
     * @param  class-string  $listener
     * @param  object  $event
     * @return bool
     */
    public function isHeld(string $listener, object $event): bool
    {
        return $this->isDeferring
            && $event instanceof HookCalled
            && $this->reflectors->make($listener)->hasAttribute(DisplayOnly::class);
    }

    /**
     * Keeps a listener's delivery to run after the answer.
     *
     * @param  Closure(): void  $deliver
     */
    public function hold(Closure $deliver): void
    {
        $this->held[] = $deliver;
    }

    /**
     * Runs the held deliveries in their order, also those they raise themselves.
     */
    public function runHeld(): void
    {
        $this->isDeferring = false;

        while ($this->held !== []) {
            $deliver = array_shift($this->held);

            $deliver();
        }
    }
}
