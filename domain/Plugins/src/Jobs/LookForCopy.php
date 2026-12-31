<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Carbon\CarbonImmutable;
use Domain\Plugins\Enums\MissingToolAnswer;
use Domain\Plugins\Support\CopyCallEnder;
use Domain\Plugins\Support\CopyRequests;
use Domain\Plugins\Support\ReceivedFileDisk;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Ends a call whose copy does not come, with the reason, and looks again while the machine still sends it.
 */
final class LookForCopy implements BusMessage, ShouldQueue
{
    use Queueable;

    /**
     * How long a machine has to start sending, in seconds.
     */
    private const int START_SECONDS = 40;

    /**
     * The seconds between two looks at a machine that sends.
     */
    private const int SECONDS_BETWEEN = 15;

    /**
     * The most seconds a machine may take from the call until the files are here.
     */
    private const int SECONDS_LIMIT = 300;

    public function __construct(
        public readonly string $processId,
        public readonly CarbonImmutable $calledAt,
        public readonly CarbonImmutable $dueAt,
    ) {}

    /**
     * The first look at the copy of a call made now.
     */
    public static function afterCall(string $processId): self
    {
        $now = CarbonImmutable::now();

        return self::at($processId, $now, $now->addSeconds(self::START_SECONDS));
    }

    /**
     * Ends the call when its machine never started or ended without sending; nothing once the files are here.
     */
    public function handle(
        CopyRequests $requests,
        ReceivedFileDisk $received,
        ShellSegmentReader $segments,
        CopyCallEnder $calls,
        Dispatcher $jobs,
    ): void {
        $now = CarbonImmutable::now();

        // A queue that runs work at once looks too early.
        if ($now->isBefore($this->dueAt)) {
            return;
        }

        if (! $requests->isAwaited($this->processId) || $received->has($this->processId)) {
            return;
        }

        $sending = $segments->segment($this->processId)
            ->filter(static fn (ShellSegmentTime $time): bool => $time->startedAt->isDefined());

        if ($sending->isEmpty()) {
            $calls->endWithout($this->processId, MissingToolAnswer::NotStarted);

            return;
        }

        $isRunning = $sending->filter(static fn (ShellSegmentTime $time): bool => $time->isRunning())->isDefined();

        if ($isRunning && $now->isBefore($this->calledAt->addSeconds(self::SECONDS_LIMIT))) {
            $jobs->dispatch(self::at($this->processId, $this->calledAt, $now->addSeconds(self::SECONDS_BETWEEN)));

            return;
        }

        $calls->endWithout($this->processId, MissingToolAnswer::NotSent);
    }

    /**
     * The look that is due at the moment.
     */
    private static function at(string $processId, CarbonImmutable $calledAt, CarbonImmutable $dueAt): self
    {
        return new self($processId, $calledAt, $dueAt)->delay($dueAt);
    }
}
