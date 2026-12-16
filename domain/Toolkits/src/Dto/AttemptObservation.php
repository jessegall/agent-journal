<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Toolkits\Data\ProgramCheckData;
use Domain\Toolkits\Enums\AttemptOperation;
use PhpOption\Option;

/**
 * What a worker reports about its attempt: the operation, the build version it was queued at, the attempt's number and
 * secret, the catalogue release it runs under, and what it saw: a step it installed, a program it checked, the image it
 * made, and whether an install step failed for good.
 */
final class AttemptObservation extends JournalDto
{
    /**
     * @param  AttemptOperation  $operation
     * @param  int  $queuedVersion
     * @param  int  $number  the attempt's number; 0 for a claim
     * @param  string  $secret
     * @param  string  $release
     * @param  Option<string>  $step  the key of an install step it finished
     * @param  Option<ProgramCheckData>  $check
     * @param  Option<string>  $imageDigest
     * @param  bool  $installFailed
     */
    public function __construct(
        public readonly AttemptOperation $operation,
        public readonly int $queuedVersion,
        public readonly int $number,
        public readonly string $secret,
        public readonly string $release,
        public readonly Option $step,
        public readonly Option $check,
        public readonly Option $imageDigest,
        public readonly bool $installFailed,
    ) {}

    /**
     * Whether the worker claims the queued build.
     */
    public function claims(): bool
    {
        return $this->operation->is(AttemptOperation::Claim);
    }

    /**
     * Whether the worker reports how far it came and goes on.
     */
    public function continues(): bool
    {
        return $this->operation->is(AttemptOperation::Checkpoint);
    }

    /**
     * The hash the attempt keeps of the worker's secret.
     */
    public function secretHash(): string
    {
        return hash('sha256', $this->secret);
    }
}
