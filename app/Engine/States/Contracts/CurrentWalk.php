<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\States;
use Closure;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps what the states of one walk of a stack read together.
 */
#[Scoped]
#[Bind(States\CurrentWalk::class)]
interface CurrentWalk
{
    /**
     * What the closure gives, read once for all states of the walk that runs, and each time anew between walks.
     *
     * @template T
     *
     * @param  string  $key
     * @param  Closure(): T  $read
     * @return T
     */
    public function remember(string $key, Closure $read): mixed;
}
