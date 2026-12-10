<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use Closure;

/**
 * @deprecated
 */
interface RequestKey
{
    public const int LONGEST = 128;

    /**
     * Keeps the idempotency key the running request carries, so its write is receipted under it.
     */
    public function set(string $key): void;

    /**
     * The key of this request's write, or null when the call carries none.
     */
    public function key(): string|null;

    /**
     * @param  class-string  $command
     */
    public function requireFor(string $command): string;

    /**
     * Runs a write under its own receipt key and restores the enclosing request afterward.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(string $key, Closure $work): mixed;

    /**
     * Runs the work under a key of its own, made from the request's key and the part, so each part of one request runs
     * its write once and never takes another part's receipt; a request without a key runs it as it is.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function forChild(string $piece, Closure $work): mixed;
}
