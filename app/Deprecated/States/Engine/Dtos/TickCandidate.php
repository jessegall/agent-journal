<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Dtos;

use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\Contracts\Work\TickableState;
use App\Deprecated\Support\References\WorkOccurrence;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One frame the engine may tick this pass: its stack as stored at selection, the frame, when it entered, and its
 * restored ticking state.
 *
 * @deprecated
 */
final class TickCandidate extends Dto
{
    public function __construct(
        public readonly StackTarget $target,
        #[Ulid]
        public readonly string $stackId,
        public readonly int $stackVersion,
        #[Ulid]
        public readonly string $frameId,
        public readonly int $position,
        public readonly CarbonImmutable $enteredAt,
        public readonly TickableState $state,
        public readonly WorkOccurrence $occurrence,
    ) {}
}
