<?php

declare(strict_types=1);

namespace App\Bus\Pipes;

use App\Access\Exceptions\StackLockTimedOut;
use App\Bus\CommandStops;
use App\Bus\Contracts\Pipe;
use App\Bus\EventUnitLifecycle;
use App\Bus\Values\CommandOutcome;
use App\Bus\Values\CommandTransactionRun;
use App\Reads\ReadMeter;
use App\Support\StackOperationDeadline;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

/**
 * Begins one attempt's transaction in the command's isolation, with lock and statement limits from the time the
 * operation has left, and commits it once the rest succeeds or rolls it back; a lock or statement timeout ends it as
 * timed out. A retry runs as a declared schedule, so its repeated reads are allowed.
 */
final readonly class BeginAttempt implements Pipe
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

        return $run->isRetry() ? ReadMeter::ofCurrentScope()->withinSchedule('transaction retry', $attempt) : $attempt();
    }

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     */
    private function attempt(CommandTransactionRun $run, Closure $next, StackOperationDeadline $deadline): CommandOutcome
    {
        try {
            $this->database->beginTransaction();

            return $this->lifecycle->run(
                $this->database,
                $run->name(),
                function () use ($run, $next, $deadline): CommandOutcome {
                    $this->database->statement('SET TRANSACTION ISOLATION LEVEL '.strtoupper($run->isolation->value));
                    $this->database->statement("SET LOCAL lock_timeout = '{$deadline->lockMilliseconds()}ms'");
                    $this->database->statement("SET LOCAL statement_timeout = '{$deadline->milliseconds}ms'");

                    return $next($run);
                },
                fn () => $this->database->commit(),
                fn () => $this->database->rollBack(),
            );
        } catch (QueryException $failure) {
            if (in_array($failure->getCode(), self::TIMED_OUT_CODES, true)) {
                throw StackLockTimedOut::after($deadline->milliseconds, $failure);
            }

            throw $failure;
        }
    }
}
