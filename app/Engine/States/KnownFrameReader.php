<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\Models\ActorFrame;

/**
 * Reads the frames of an actor's stack whose states a running domain registers, and builds their states.
 */
final readonly class KnownFrameReader
{
    public function __construct(
        private StateTypeRegistry $types,
        private StateBuilder $builder,
    ) {}

    /**
     * The frames of the actor's stack, top first. A frame whose state no running domain registers is passed over, with
     * every frame that came from it, and stays saved until its domain is back.
     *
     * @param  Actor  $actor
     * @return list<ActorFrame>
     */
    public function framesOf(Actor $actor): array
    {
        $frames = ActorFrame::query()->ofActor($actor->getKey())->topFirst()->get()->reverse();

        return $this->knownAmong($frames->values()->all());
    }

    /**
     * The states of the actor's stack, top first, as their frames hold them.
     *
     * @param  Actor  $actor
     * @return list<ActorState>
     */
    public function statesOf(Actor $actor): array
    {
        return array_map($this->stateOf(...), $this->framesOf($actor));
    }

    /**
     * The state a frame holds.
     */
    public function stateOf(ActorFrame $frame): ActorState
    {
        $class = $this->types->classOf($frame->type);

        return $this->builder->build($class, $frame->data, $frame->actor_id);
    }

    /**
     * Whether no running domain registers the frame's state, or the frame came from one passed over.
     *
     * @param  ActorFrame  $frame
     * @param  list<string>  $passedOver
     * @return bool
     */
    private function isPassedOver(ActorFrame $frame, array $passedOver): bool
    {
        $isFromPassedOver = $frame->parent_id->filter(static fn (string $id): bool => in_array($id, $passedOver, true))->isDefined();

        return $isFromPassedOver || ! $this->types->knows($frame->type);
    }

    /**
     * The frames a running domain registers, top first, from the frames read bottom first.
     *
     * @param  list<ActorFrame>  $frames
     * @return list<ActorFrame>
     */
    private function knownAmong(array $frames): array
    {
        $known = [];
        $passedOver = [];

        foreach ($frames as $frame) {
            if ($this->isPassedOver($frame, $passedOver)) {
                $passedOver[] = $frame->id;

                continue;
            }

            $known[] = $frame;
        }

        return array_reverse($known);
    }
}
