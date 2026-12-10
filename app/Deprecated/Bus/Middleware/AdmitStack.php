<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Middleware;

use App\Deprecated\Access\Contracts\StackAdmission;
use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Contracts\CommandMiddleware;
use App\Deprecated\Support\StackOperationDeadline;
use Closure;

/**
 * Admits a command of a signed agent to its own session's stack before any transaction starts, so the operations on
 * one stack run one after another; a nested command joins the admission of its outer one.
 *
 * @deprecated
 */
final readonly class AdmitStack implements CommandMiddleware
{
    public function __construct(private StackAdmission $admission, private StackOperationDeadline $deadline) {}

    public function handle(CommandCall $call, Closure $next): mixed
    {
        return $this->admission->admitCaller($this->deadline, fn (): mixed => $next($call));
    }
}
