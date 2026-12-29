<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Domains\PageMemory;
use App\Engine\Reflection\ReflectorFactory;
use App\Engine\Sessions\Events\HookCalled;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * Holds the display-only listeners of the hook calls of a request that answers first, as a hook whose driver waits, and
 * runs them in the order they were raised once the answer went out. Of events handled in one go it holds only those that
 * show how something stands, each once.
 */
#[Scoped]
final class DeferredDisplays
{
    private bool $isDeferring = false;

    private bool $isGathering = false;

    /**
     * What runs once after all held ones, by a key; none are kept outside a batch.
     *
     * @var array<string, Closure(): void>
     */
    private array $last = [];

    private bool $keepsLast = false;

    /**
     * @var array<array-key, Closure(): void>
     */
    private array $held = [];

    public function __construct(
        private readonly ReflectorFactory $reflectors,
        private readonly PageMemory $page,
    ) {}

    /**
     * Holds display-only listeners from now until the held ones run.
     */
    public function deferFromNow(): void
    {
        $this->isDeferring = true;
    }

    /**
     * Holds, from now until the held ones run, the display-only listeners that show how something stands.
     */
    public function gatherFromNow(): void
    {
        $this->isGathering = true;
        $this->keepsLast = true;
    }

    /**
     * Keeps the delivery until every held one ran, in place of an earlier one with the key; false outside a batch, where
     * it has to run at once.
     *
     * @param  string  $key
     * @param  Closure(): void  $deliver
     * @return bool
     */
    public function keepForLast(string $key, Closure $deliver): bool
    {
        if ($this->keepsLast) {
            $this->last[$key] = $deliver;
        }

        return $this->keepsLast;
    }

    /**
     * Ends the batch and runs what was kept for last.
     */
    public function runLast(): void
    {
        $this->keepsLast = false;

        $last = $this->last;

        $this->last = [];

        foreach ($last as $deliver) {
            $deliver();
        }
    }

    /**
     * Whether the listener waits because more events follow that change what it shows.
     *
     * @phpstan-assert-if-true class-string<NewestDisplay> $listener
     *
     * @param  class-string  $listener
     * @return bool
     */
    public function isGathered(string $listener): bool
    {
        return $this->isGathering && $this->reflectors->make($listener)->implements(NewestDisplay::class);
    }

    /**
     * Keeps a delivery of the listener in place of an earlier one that shows the same; an event that changes nothing on a
     * page leaves none.
     *
     * @param  class-string<NewestDisplay>  $listener
     * @param  object  $event
     * @param  Closure(): void  $deliver
     */
    public function holdNewest(string $listener, object $event, Closure $deliver): void
    {
        foreach ($listener::shownBy($event) as $shown) {
            $key = "{$listener} {$shown}";

            unset($this->held[$key]);

            $this->held[$key] = $deliver;
        }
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
     * Runs the held deliveries in their order, also those they raise themselves. What one of them read, the others use.
     */
    public function runHeld(): void
    {
        $this->isDeferring = false;
        $this->isGathering = false;

        $this->page->during($this->deliverHeld(...));
    }

    /**
     * Runs the held deliveries until none is left.
     */
    private function deliverHeld(): void
    {
        while ($this->held !== []) {
            $deliver = array_shift($this->held);

            $deliver();
        }
    }
}
