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
     * How many walks began.
     */
    private int $begun = 0;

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
        $interrupted = $this->number;
        $this->number = new Some(++$this->begun);

        try {
            $walk();
        } finally {
            $this->number = $interrupted;
        }
    }
}
