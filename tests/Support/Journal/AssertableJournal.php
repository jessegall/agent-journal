<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\MessagesSent;
use Closure;
use PHPUnit\Framework\Assert;

/**
 * What a journal can be asserted on whatever it holds: which events it raised.
 *
 * A domain adds what is true for it in a class of its own that extends this one, in its own tests folder. Name that class
 * as the type of a closure's parameter and the journal makes it.
 */
class AssertableJournal
{
    /**
     * As the number of times: raised at all, however often.
     */
    public const int AT_LEAST_ONCE = -1;

    /**
     * The event classes an assertion named.
     *
     * @var array<class-string, true>
     */
    private array $named = [];

    public function __construct(protected readonly Seen $seen) {}

    /**
     * Asserts the event was raised and matches, at least once, or exactly this many times; 0 says it was not.
     *
     * @template TEvent of object
     *
     * @param  class-string<TEvent>  $event
     * @param  Closure(TEvent): bool  $matches
     * @param  int  $times  at least once when left out
     * @return static
     */
    public function assertRaised(
        string $event,
        Closure $matches = static function (): bool {
            return true;
        },
        int $times = self::AT_LEAST_ONCE,
    ): static {
        $this->named[$event] = true;

        $found = count($this->raisedOf($event, $matches));

        if ($times === self::AT_LEAST_ONCE) {
            Assert::assertGreaterThan(0, $found, "{$event} was not raised.{$this->raisedList()}");

            return $this;
        }

        Assert::assertSame($times, $found, "{$event} was raised {$found} times.{$this->raisedList()}");

        return $this;
    }

    /**
     * Asserts the events were raised in this order, with others between them as they may.
     *
     * @param  class-string  ...$events
     * @return static
     */
    public function assertRaisedInOrder(string ...$events): static
    {
        $next = 0;

        foreach ($this->seen->events() as $raised) {
            if ($next < count($events) && $raised::class === $events[$next]) {
                $this->named[$events[$next]] = true;

                $next++;
            }
        }

        $missing = $events[$next] ?? '';

        Assert::assertSame(count($events), $next, "{$missing} was not raised in its place.{$this->raisedList()}");

        return $this;
    }

    /**
     * Asserts the journal raised no event but those an assertion before this one named.
     *
     * @return static
     */
    public function assertNothingElseRaised(): static
    {
        $others = array_filter($this->seen->events(), $this->isUnnamed(...));
        $names = implode(', ', array_unique(array_map(get_class(...), $others)));

        Assert::assertSame('', $names, "Also raised: {$names}.");

        return $this;
    }

    /**
     * The raised events of the class that match.
     *
     * @param  class-string  $event
     * @param  Closure  $matches
     * @return list<object>
     */
    private function raisedOf(string $event, Closure $matches): array
    {
        return array_values(array_filter(
            $this->seen->events(),
            static fn (object $raised): bool => $raised::class === $event && $matches($raised),
        ));
    }

    /**
     * Whether the event is one of the journal that no assertion named.
     */
    private function isUnnamed(object $event): bool
    {
        return $event instanceof BusMessage && ! $event instanceof MessagesSent && ! isset($this->named[$event::class]);
    }

    /**
     * The events that were raised, to end a failure with.
     */
    private function raisedList(): string
    {
        $names = implode(', ', array_map(get_class(...), $this->seen->events()));

        return " Raised: {$names}.";
    }
}
