<?php

declare(strict_types=1);

namespace App\Projects\Data;

use App\Agents\Data\CommitObservation;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Dto;

/**
 * What the host found in an actor's checkout at one sample: whether it could read it, whether it is dirty, whether it
 * is positively clean, its generation and when it looked. Clean is never the negation of dirty: a failed read is
 * neither. A sample read for a binding's checkout also names its commit.
 */
final class WorkspaceFacts extends Dto
{
    public function __construct(
        public readonly bool $isAvailable,
        public readonly bool $isDirty,
        public readonly bool $isClean,
        public readonly int $generation,
        public readonly CarbonImmutable $sampledAt,
        public readonly CommitObservation $commit,
    ) {}
}
