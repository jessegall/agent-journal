<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Bus\Exceptions\CommandDeclarationInvalid;
use Carbon\CarbonImmutable;

/**
 * How long a command's receipt answers a repeat, and how long after that its key stays refused. A command that
 * declares no RequiresRequestKey keeps its receipt 30 days and then forgets the key.
 *
 * @deprecated
 */
final readonly class ReceiptRetention
{
    public const int STANDARD_DAYS = 30;

    private function __construct(public int $retentionDays, public int|null $refusalDays = null) {}

    public static function standard(): self
    {
        return new self(self::STANDARD_DAYS, self::STANDARD_DAYS);
    }

    /**
     * @param  class-string  $command
     */
    public static function declaredBy(string $command, RequiresRequestKey $declaration): self
    {
        if (self::hasInvalidRetention($declaration)) {
            throw CommandDeclarationInvalid::for($command, 'RequiresRequestKey keeps a receipt at least a day and its tombstone no shorter than the receipt');
        }

        return new self($declaration->retentionDays, $declaration->refusalDays);
    }

    /**
     * The retention of a key kept for its actor: it answers for the given days and refuses for good after them.
     *
     * @param  class-string  $command
     */
    public static function retainedForActor(string $command, RetainedActorRequestKey $declaration): self
    {
        if (self::hasInvalidResultDays($declaration)) {
            throw CommandDeclarationInvalid::for($command, 'RetainedActorRequestKey answers for at least a day');
        }

        return new self($declaration->resultDays);
    }

    public function repliesUntil(CarbonImmutable $taken): CarbonImmutable
    {
        return $taken->addDays($this->retentionDays);
    }

    /**
     * The day the key may be used again; none for a key that stays refused for good.
     */
    public function refusesUntil(CarbonImmutable $taken): CarbonImmutable|null
    {
        if ($this->refusalDays === null) {
            return null;
        }

        return $taken->addDays($this->refusalDays);
    }

    private static function hasInvalidRetention(RequiresRequestKey $declaration): bool
    {
        return $declaration->retentionDays < 1 || $declaration->refusalDays < $declaration->retentionDays;
    }

    private static function hasInvalidResultDays(RetainedActorRequestKey $declaration): bool
    {
        return $declaration->resultDays < 1;
    }
}
