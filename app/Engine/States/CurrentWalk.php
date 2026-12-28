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

    public function __construct()
    {
        $this->number = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function number(): Option
    {
        return $this->number;
    }

    /**
     * Runs the walk under a number of its own, and gives a walk it interrupted its number back.
     *
     * @param  Closure(): void  $walk
     */
    public function during(Closure $walk): void
    {
        $this->walks++;

        $this->underNumber($walk);

        $this->isClosed = false;
    }

    /**
     * Begins a walk of several parts, each run by goOn, which share what they read.
     */
    public function begin(): void
    {
        $this->walks++;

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
            $this->walks++;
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
