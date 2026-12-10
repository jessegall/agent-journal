<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions;

use App\Deprecated\Bus\Contracts\AdvisoryLock;
use Closure;

/**
 * Serializes external driver work for the same session.
 *
 * @deprecated
 */
final readonly class SessionDriverLock
{
    public function __construct(private AdvisoryLock $lock) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(string $sessionId, Closure $work): mixed
    {
        return $this->lock->lock("session-driver:{$sessionId}", $work);
    }
}
