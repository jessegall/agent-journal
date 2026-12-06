<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Bus\AdvisoryLock;
use Closure;

final readonly class SignInAttemptLock
{
    public function __construct(private AdvisoryLock $lock) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function within(string $attemptId, Closure $work): mixed
    {
        return $this->lock->lock("sign-in-attempt:{$attemptId}", $work);
    }
}
