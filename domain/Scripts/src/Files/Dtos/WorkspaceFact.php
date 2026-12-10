<?php

declare(strict_types=1);

namespace Domain\Scripts\Files\Dtos;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Dto;

/**
 * What the host found in an actor's checkout at one sample: whether it could read it, whether it is dirty, whether it
 * is positively clean, its generation and when it looked. Clean is never the negation of dirty: a failed read is
 * neither.
 *
 * @deprecated
 */
final class WorkspaceFact extends Dto
{
    public function __construct(
        public readonly bool $isAvailable,
        public readonly bool $isDirty,
        public readonly bool $isClean,
        public readonly int $generation,
        public readonly CarbonImmutable $sampledAt,
    ) {}
}
