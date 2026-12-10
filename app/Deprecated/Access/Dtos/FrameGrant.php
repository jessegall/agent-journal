<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\States\Data\StackTarget;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * The engine delivering a tick to one frame: its commands may act on that frame's stack target only.
 *
 * @deprecated
 */
final class FrameGrant extends Dto
{
    public function __construct(
        public readonly StackTarget $target,
        #[Ulid]
        public readonly string $frameId,
    ) {}

    public function allowsTarget(StackTarget $target): bool
    {
        return $this->target->isSameAs($target);
    }

    public function description(): string
    {
        return "frame {$this->frameId} of {$this->target->description()}";
    }
}
