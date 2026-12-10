<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Access\Exceptions\StackLockTimedOut;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\Dtos\CommandOutcome;
use App\Deprecated\Bus\Dtos\CommandTransactionRun;
use App\Deprecated\Bus\Dtos\TransactionSetup;
use App\Deprecated\Bus\EventUnitLifecycle;
use App\Deprecated\Support\StackOperationDeadline;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

/**
 * Starts one attempt's transaction in the command's isolation, with lock and statement limits from the time the
 * operation has left, and commits it once the rest succeeds or rolls it back; a lock or statement timeout ends it as
 * timed out. A retry runs as a declared schedule, so its repeated reads are allowed.
 *
 * @deprecated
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
        private EventUnitLifecycle $lifecycle,
    ) {}

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     *
     * @throws StackLockTimedOut
     */
    public function handle(CommandTransactionRun $run, Closure $next): CommandOutcome
    {
        $deadline = $this->deadline;

        if ($deadline->hasRunOut()) {
            throw StackLockTimedOut::spent(-$deadline->milliseconds);
        }

        return $this->attempt($run, $next, $deadline);
    }

    /**
     * @param  Closure(CommandTransactionRun): CommandOutcome  $next
     */
    private function attempt(
        CommandTransactionRun $run,
        Closure $next,
        StackOperationDeadline $deadline,
    ): CommandOutcome {
        try {
            $owner = $run->name();
            $options = TransactionSetup::within($deadline, $run->isolation);

            return $this->lifecycle->run(
                $this->database,
                $owner,
                fn (): CommandOutcome => $next($run),
                $options,
            );
        } catch (QueryException $failure) {
            if ($this->hasTimeoutCode($failure)) {
                throw StackLockTimedOut::after($deadline->milliseconds, $failure);
            }

            throw $failure;
        }
    }

    private function hasTimeoutCode(QueryException $failure): bool
    {
        return in_array($failure->getCode(), self::TIMED_OUT_CODES, true);
    }
}
