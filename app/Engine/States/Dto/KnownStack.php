<?php

declare(strict_types=1);

namespace App\Engine\States\Dto;

use App\Engine\States\Models\ActorFrame;

/**
 * An actor's known frames, bottom first, with how many frames of any domain came from each, read together.
 */
final readonly class KnownStack
{
    /**
     * @param  list<ActorFrame>  $frames
     * @param  array<string, int>  $childCounts  by frame id; 0 for a frame no other came from
     */
    public function __construct(public array $frames, public array $childCounts) {}
}
