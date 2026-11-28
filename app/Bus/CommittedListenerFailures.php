<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\CommandRefusal;
use App\Bus\Contracts\CommittedListenerFailures as CommittedListenerFailuresContract;
use App\Bus\Contracts\FailedListenerFollowUp;
use App\Bus\Exceptions\CommittedFactListenerFailed;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;

/**
 * Reports the failure of a listener on a committed fact once, as the write stands, and hands it to what follows it
 * up, such as the retry of a runtime's continuation.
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

        // A refusal is the answer of the work itself, so nothing follows it; a follow-up that fails is reported too.
        if ($failure->run === null || $failure->cause instanceof CommandRefusal) {
            return;
        }

        try {
            $this->container->make(FailedListenerFollowUp::class)->follow($failure);
        } catch (Throwable $followUpFailure) {
            $this->exceptions->report($followUpFailure);
        }
    }
}
