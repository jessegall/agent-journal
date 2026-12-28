<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Which walk of a stack runs now. The commands its states yield run after it, so what a state read during a walk holds
 * for the other states of that walk, and for no other.
 */
#[Scoped]
final class CurrentWalk implements Contracts\CurrentWalk
{
    /**
     * How many walks there were.
     */
    private int $walks = 0;

    /**
     * Whether nothing may go on in the walk that began last.
     */
    private bool $isClosed = true;

    /**
     * The number of the walk that runs; none between walks.
     *
     * @var Option<int>
     */
    private Option $number;

    /**
     * What was read in the walk that began last, and in one it interrupted since, by the number of the walk and a key.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $read = [];

    public function __construct()
    {
        $this->number = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function remember(string $key, Closure $read): mixed
    {
        foreach ($this->number as $number) {
            return $this->read[$number][$key] ??= $read();
        }

        return $read();
    }

    /**
     * Runs the walk under a number of its own, and gives a walk it interrupted its number back.
     *
     * @param  Closure(): void  $walk
     */
    public function during(Closure $walk): void
    {
        $this->startNext();

        $this->underNumber($walk);

        $this->isClosed = false;
    }

    /**
     * Runs work that is no walk of a stack, such as an overview, as one: its parts share what they read, and nothing goes
     * on in it afterwards.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function alone(Closure $work): mixed
    {
        $this->startNext();

        $this->isClosed = true;

        return $this->underNumber($work);
    }

    /**
     * Begins a walk of several parts, each run by goOn, which share what they read.
     */
    public function begin(): void
    {
        $this->startNext();

        $this->isClosed = false;
    }

    /**
     * Runs the work as a part of the last walk, so it shares what that read, and gives its result; in a walk of its own
     * once that one is closed.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function goOn(Closure $work): mixed
    {
        if ($this->isClosed) {
            $this->startNext();
        }

        return $this->underNumber($work);
    }

    /**
     * Closes the last walk, as what its states yielded may change what they read.
     */
    public function close(): void
    {
        $this->isClosed = true;
    }

    /**
     * Gives the next walk a number of its own, and lets go of what was read before it.
     */
    private function startNext(): void
    {
        $this->walks++;

        $this->read = [];
    }

    /**
     * Runs the work under the number of the walk that began last, and gives its result.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    private function underNumber(Closure $work): mixed
    {
        $interrupted = $this->number;

        $this->number = new Some($this->walks);

        try {
            return $work();
        } finally {
            $this->number = $interrupted;
        }
    }
}
