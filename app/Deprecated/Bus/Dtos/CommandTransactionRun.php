<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Enums\TransactionIsolation;
use Closure;
use Spatie\LaravelData\Dto;
use App\Deprecated\Bus\Dtos\CommandOutcome;

/**
 * One command on its way through the command transaction pipeline: the call, the command itself to run at the end,
 * whether a transaction was open when it came, and what the steps before learned: the isolation it runs in and its
 * attempt.
 *
 * @deprecated
 */
final class CommandTransactionRun extends Dto
{
    /**
     * @param  Closure(): mixed  $command
     */
    public function __construct(
        public readonly CommandCall $call,
        public readonly Closure $command,
        public readonly bool $isJoining,
        public readonly TransactionIsolation $isolation,
        public readonly int $attempt = 1,
    ) {}

    /**
     * @param  Closure(): mixed  $command
     */
    public static function of(CommandCall $call, Closure $command, bool $isJoining): self
    {
        return new self($call, $command, $isJoining, TransactionIsolation::neededBy($call));
    }

    public function inIsolation(TransactionIsolation $isolation): self
    {
        return clone ($this, ['isolation' => $isolation]);
    }

    public function forAttempt(int $attempt): self
    {
        return clone ($this, ['attempt' => $attempt]);
    }

    public function isRetry(): bool
    {
        return $this->attempt > 1;
    }

    public function name(): string
    {
        return $this->call->name();
    }

    /**
     * Runs the command itself, past every step, and keeps what it answered.
     */
    public function runCommand(): CommandOutcome
    {
        return new CommandOutcome(($this->command)());
    }
}
