<?php

declare(strict_types=1);

namespace App\Engine\States\Dto;

use App\Engine\States\Models\ActorFrame;

/**
 * An actor's known frames, with how many frames of any domain came from each and where the next one goes, read
 * together.
 */
final readonly class KnownStack
{
    /**
     * @param  list<ActorFrame>  $frames  top first
     * @param  array<string, int>  $childCounts  by frame id; 0 for a frame no other came from
     * @param  FramePosition  $positionOnTop  the depth above the top frame, whichever domain it came from
     */
    public function __construct(
        public array $frames,
        public array $childCounts,
        public FramePosition $positionOnTop,
    ) {}

    /**
     * The known frames of the type, in the same order.
     *
     * @param  string  $type
     * @return list<ActorFrame>
     */
    public function framesOfType(string $type): array
    {
        return array_values(array_filter($this->frames, static fn (ActorFrame $frame): bool => $frame->type === $type));
    }
}
