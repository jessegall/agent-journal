<?php

declare(strict_types=1);

namespace App\Bus\Values;

use App\Bus\CommandCall;
use App\Bus\Enums\TransactionIsolation;
use Closure;

/**
 * One command on its way through the command transaction pipeline: the call, the command itself to run at the end,
 * whether a transaction was open when it came, and what the steps before learned: the isolation it runs in and its
 * attempt.
 */
final readonly class CommandTransactionRun
{
    /**
     * @param  Closure(): mixed  $command
     */
    public function __construct(
        public CommandCall $call,
        public Closure $command,
        public bool $isJoining,
        public TransactionIsolation $isolation,
        public int $attempt = 1,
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
