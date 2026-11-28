<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\CommittedListenerFailures as CommittedListenerFailuresContract;
use App\Bus\Exceptions\CommittedFactListenerFailed;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;

/**
 * Reports the failure of a listener on a committed fact once, as the write stands, and hands a marked listener on
 * to its retry.
 */
final readonly class CommittedListenerFailures implements CommittedListenerFailuresContract
{
    public function __construct(
        private ExceptionHandler $exceptions,
        private Container $container,
    ) {}

    public function take(CommittedFactListenerFailed $failure): void
    {
        $this->exceptions->report($failure);

        if ($failure->run !== null) {
            try {
                $this->container->make(ListenerRetries::class)->schedule($failure);
            } catch (Throwable $queueFailure) {
                $this->exceptions->report($queueFailure);
            }
        }
    }
}
