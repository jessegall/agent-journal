<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Deprecated\Shell\Enums\Outcome;
use App\Deprecated\Shell\Exceptions\VerificationContractInvalid;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One exit status a check may end with, what it means, and the output evidence that must go with it, such as
 * summary.failed == 0. A signal is never a status.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ExitBranch extends Data
{
    public function __construct(
        public readonly int $status,
        public readonly Outcome $outcome,
        public readonly string $requires,
    ) {}

    /**
     * @throws VerificationContractInvalid
     */
    public static function of(int $status, Outcome $outcome, string $requires): self
    {
        if (self::hasInvalidExitStatus($status)) {
            throw VerificationContractInvalid::field("exits.{$status}", 'an exit status is a number from 0 to 255');
        }

        if (self::hasBlankRequirement($requires)) {
            throw VerificationContractInvalid::field(
                "exits.{$status}.requires",
                'each exit names the output evidence it requires',
            );
        }

        return new self($status, $outcome, $requires);
    }

    private static function hasInvalidExitStatus(int $status): bool
    {
        return $status < 0 || $status > 255;
    }

    private static function hasBlankRequirement(string $requires): bool
    {
        return trim($requires) === '';
    }
}
