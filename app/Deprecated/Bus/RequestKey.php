<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\RequestKey as RequestKeyContract;
use App\Deprecated\Bus\Exceptions\RequestKeyInvalid;
use App\Deprecated\Bus\Exceptions\RequestKeyMissing;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request key of this request's write, set by the transport that received it, and which command dispatch is the
 * outermost one: only that one is receipted under the key. Scoped, so the next request starts with none.
 *
 * @deprecated
 */
#[Scoped]
final class RequestKey implements RequestKeyContract
{
    private const string FORM = '/^[A-Za-z0-9-]+$/';

    /**
     * The most characters of the request's key a part's own key keeps, leaving room for the part's hash.
     */
    private const int CHILD_KEY_PREFIX_LIMIT = 100;

    private const int CHILD_DIGEST_LENGTH = 16;

    private string|null $key = null;

    private int $depth = 0;

    /**
     * @throws RequestKeyInvalid
     */
    public function set(string $key): void
    {
        if ($this->hasInvalidKeyForm($key)) {
            throw RequestKeyInvalid::for($key);
        }

        $this->key = $key;
    }

    /**
     * The key of this request's write, or null when the call carries none.
     */
    public function key(): string|null
    {
        return $this->key;
    }

    /**
     * @param  class-string  $command
     */
    public function requireFor(string $command): string
    {
        if ($this->key === null) {
            throw RequestKeyMissing::for($command);
        }

        return $this->key;
    }

    /**
     * Runs work with no request key, such as the listeners a keyed write set off once it committed.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function withoutKey(Closure $work): mixed
    {
        $key = $this->key;
        $this->key = null;

        try {
            return $work();
        } finally {
            $this->key = $key;
        }
    }

    /**
     * Runs one command dispatch, counting how deep it is nested.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function dispatching(Closure $work): mixed
    {
        $this->depth++;

        try {
            return $work();
        } finally {
            $this->depth--;
        }
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(string $key, Closure $work): mixed
    {
        $before = [
            $this->key,
            $this->depth,
        ];

        $this->set($key);
        $this->depth = 0;

        try {
            return $work();
        } finally {
            [$this->key, $this->depth] = $before;
        }
    }

    /**
     * Runs the work under a key of its own, made from the request's key and the part, so each part of one request runs
     * its write once and never takes another part's receipt; a request without a key runs it as it is.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function forChild(string $piece, Closure $work): mixed
    {
        if ($this->key === null) {
            return $work();
        }

        return $this->within((string) $this->partitionKeyFor($piece), $work);
    }

    /**
     * The key a partition of this request's write is receipted under, made from the request's key and the part as
     * forChild makes it, without changing the request's key; none for a request without a key.
     */
    public function partitionKeyFor(string $piece): string|null
    {
        if ($this->key === null) {
            return null;
        }

        $fullDigest = hash('sha256', $this->key.$piece);
        $digest = substr($fullDigest, 0, self::CHILD_DIGEST_LENGTH);

        return substr($this->key, 0, self::CHILD_KEY_PREFIX_LIMIT).'-'.$digest;
    }

    /**
     * The key the command running now is receipted under: the request's key for the outermost command, null for a
     * nested one or a request without a key.
     */
    public function keyOfCurrentCommand(): string|null
    {
        if ($this->isOuterKeyScope()) {
            return $this->key;
        }

        return null;
    }

    /**
     * Whether the command running now is the outermost one and the request carries no key for it.
     */
    public function isMissingForCurrentCommand(): bool
    {
        return $this->depth === 1 && $this->key === null;
    }

    private function hasInvalidKeyForm(string $key): bool
    {
        return strlen($key) > self::LONGEST || preg_match(self::FORM, $key) !== 1;
    }

    private function isOuterKeyScope(): bool
    {
        return $this->depth === 1;
    }
}
