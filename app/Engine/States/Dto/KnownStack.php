<?php

declare(strict_types=1);

namespace App\Engine\States\Dto;

use App\Engine\Options\Option;
use App\Engine\States\Models\ActorFrame;
use Closure;
use Generator;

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
     * The finished states of the frames no other frame came from, by their frame and top first. A frame counts as gone
     * once it is given, so its parent can follow.
     *
     * @template TState
     *
     * @param  Closure(ActorFrame): Option<TState>  $finishedStateOf
     * @return Generator<ActorFrame, TState>
     */
    public function finishedLeaves(Closure $finishedStateOf): Generator
    {
        $childCounts = $this->childCounts;

        foreach ($this->frames as $frame) {
            if ($childCounts[$frame->id] !== 0) {
                continue;
            }

            foreach ($finishedStateOf($frame) as $state) {
                yield $frame => $state;

                foreach ($frame->parent_id as $parentId) {
                    $childCounts[$parentId]--;
                }
            }
        }
    }

    /**
     * The known frames of the type, in the same order.
     *
     * @param  string  $type
     * @return list<ActorFrame>
     */
    public function framesOfType(string $type): array
    {
        return $this->framesOfTypes([$type]);
    }

    /**
     * The known frames of any of the types, in the same order.
     *
     * @param  list<string>  $types
     * @return list<ActorFrame>
     */
    public function framesOfTypes(array $types): array
    {
        return array_values(array_filter($this->frames, self::isOfTypes(?, $types)));
    }

    /**
     * Whether the frame is of one of the types.
     *
     * @param  ActorFrame  $frame
     * @param  list<string>  $types
     * @return bool
     */
    private static function isOfTypes(ActorFrame $frame, array $types): bool
    {
        return in_array($frame->type, $types, true);
    }
}
