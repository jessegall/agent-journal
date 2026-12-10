<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Jobs;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Deprecated\Sessions\Resources\SessionDriverResource;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Stops a kept driver once it idled to its deadline; a turn since or a later deadline keeps it, and the idle sweep
 * catches a stop this job missed.
 *
 * @deprecated
 */
final class StopIdleDriver implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * @param  string  $idleDeadline  the deadline the driver started idling towards, as ISO 8601
     */
    public function __construct(
        public readonly string $sessionId,
        public readonly string $generation,
        public readonly string $idleDeadline,
    ) {}

    /**
     * The stop of the driver at the deadline it just started idling towards, due at that deadline.
     */
    public static function atDeadlineOf(SessionDriverResource $driver, CarbonImmutable $deadline): self
    {
        $stop = new self($driver->sessionId, $driver->generation, $deadline->toIso8601String());

        return $stop->delay($deadline);
    }

    public function handle(JournalCommandDispatcher $journal): void
    {
        $stop = new StopSessionDriverCommand($this->sessionId, $this->generation, $this->idleDeadline);

        $journal->run('idle driver', $stop);
    }
}
