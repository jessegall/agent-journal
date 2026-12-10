<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\Bus\Enums\TransactionIsolation;
use App\Deprecated\Support\StackOperationDeadline;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Dto;

/**
 * What a transaction is opened with: its isolation, or the database's own when it names none, whether it only reads, and
 * how long it waits for a lock and lets a statement run, where 0 is no limit.
 *
 * @deprecated
 */
final class TransactionSetup extends Dto
{
    public const int NO_LIMIT = 0;

    /**
     * @param  Option<TransactionIsolation>  $isolation
     */
    private function __construct(
        public readonly Option $isolation,
        public readonly bool $isReadOnly,
        public readonly int $lockMilliseconds,
        public readonly int $statementMilliseconds,
    ) {}

    /**
     * A transaction in this isolation that waits for a lock and runs each statement only as long as the deadline
     * allows.
     */
    public static function within(StackOperationDeadline $deadline, TransactionIsolation $isolation): self
    {
        return new self(new Some($isolation), false, $deadline->lockMilliseconds(), $deadline->milliseconds);
    }

    /**
     * A transaction in the database's own isolation, limited as the deadline allows; it may be a savepoint of one
     * already open.
     */
    public static function limitedBy(StackOperationDeadline $deadline): self
    {
        return new self(None::create(), false, $deadline->lockMilliseconds(), $deadline->milliseconds);
    }

    /**
     * A transaction in the database's own isolation with no limits of its own; it may be a savepoint of one already
     * open.
     */
    public static function plain(): self
    {
        return new self(None::create(), false, self::NO_LIMIT, self::NO_LIMIT);
    }

    /**
     * A transaction in this isolation with no limits of its own.
     */
    public static function isolated(TransactionIsolation $isolation): self
    {
        return new self(new Some($isolation), false, self::NO_LIMIT, self::NO_LIMIT);
    }

    /**
     * A transaction that only reads, every read from one snapshot.
     */
    public static function forReading(): self
    {
        return new self(new Some(TransactionIsolation::RepeatableRead), true, self::NO_LIMIT, self::NO_LIMIT);
    }

    /**
     * A transaction whose statements each run no longer than this.
     */
    public static function statementsWithin(int $milliseconds): self
    {
        return new self(None::create(), false, self::NO_LIMIT, max(1, $milliseconds));
    }
}
