<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\MessageRecorder;
use Closure;
use Override;

/**
 * Lets every message pass while nothing is recorded.
 */
final readonly class UnrecordedMessages implements MessageRecorder
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collected(BusMessage $message): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function during(BusMessage $message, Closure $work): mixed
    {
        return $work();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function duringPart(Command $command, Closure $work): mixed
    {
        return $work();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function doneAgain(): void {}
}
