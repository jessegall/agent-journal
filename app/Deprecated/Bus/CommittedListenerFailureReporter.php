<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\CommittedListenerFailureReporter as CommittedListenerFailuresContract;
use App\Deprecated\Bus\Exceptions\CommittedFactListenerFailed;
use Illuminate\Contracts\Debug\ExceptionHandler;

/**
 * Reports the failure of a listener on a committed fact once, as the write stands.
 *
 * @deprecated
 */
final readonly class CommittedListenerFailureReporter implements CommittedListenerFailuresContract
{
    public function __construct(private ExceptionHandler $exceptions) {}

    public function take(CommittedFactListenerFailed $failure): void
    {
        $this->exceptions->report($failure);
    }
}
