<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Access\Exceptions\StackLockTimedOut;
use App\Bus\CommandStops;
use App\Bus\Contracts\Pipe;
use App\Bus\EventUnitLifecycle;
use App\Bus\Values\CommandOutcome;
use App\Bus\Values\CommandTransactionRun;
use App\Bus\Values\TransactionOptions;
use App\Reads\ReadMeter;
use App\Support\StackOperationDeadline;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

/**
 * Starts one attempt's transaction in the command's isolation, with lock and statement limits from the time the
 * operation has left, and commits it once the rest succeeds or rolls it back; a lock or statement timeout ends it as
 * timed out. A retry runs as a declared schedule, so its repeated reads are allowed.
 */
final readonly class StartTransaction implements Pipe
{
    private const array TIMED_OUT_CODES = [
        '55P03',
        '57014',
    ];

    public function __construct(
        private ConnectionInterface $database,
        private StackOperationDeadline $deadline,
        private CommandStops $stops,
        private EventUnitLifecycle $lifecycle,
    ) {}

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     *
     * @throws StackLockTimedOut
     */
    public function handle(CommandTransactionRun $run, Closure $next): CommandOutcome
    {
        $deadline = $this->stops->limit($this->deadline);

        if ($deadline->hasRunOut()) {
            throw StackLockTimedOut::spent(-$deadline->milliseconds);
        }

        $attempt = fn (): CommandOutcome => $this->attempt($run, $next, $deadline);

        if ($run->isRetry()) {
            return ReadMeter::ofCurrentScope()->withinSchedule('transaction retry', $attempt);
        }

        return $attempt();
    }

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     */
    private function attempt(CommandTransactionRun $run, Closure $next, StackOperationDeadline $deadline): CommandOutcome
    {
        try {
            return $this->lifecycle->run(
                $this->database,
                $run->name(),
                fn (): CommandOutcome => $next($run),
                TransactionOptions::within($deadline, $run->isolation),
            );
        } catch (QueryException $failure) {
            if (in_array($failure->getCode(), self::TIMED_OUT_CODES, true)) {
                throw StackLockTimedOut::after($deadline->milliseconds, $failure);
            }

            throw $failure;
        }
    }
}
