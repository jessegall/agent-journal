<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Dto\FramePosition;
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
        $frames = ActorFrame::query()->forActor($actor->getKey())->topFirst()->get()->reverse();
        $known = $this->knownAmong($frames->values()->all());

        return $this->besideParentsPlaced($known);
    }

    /**
     * How many frames came from each frame of the actor's stack, whichever domain they belong to, by the frame's id; 0 for
     * a frame no other came from.
     *
     * @param  Actor  $actor
     * @return array<string, int>
     */
    public function childCountsOf(Actor $actor): array
    {
        $frames = ActorFrame::query()->forActor($actor->getKey())->get();
        $parentIds = $frames->flatMap(self::parentIdsOf(...))->all();
        $none = array_fill_keys($frames->modelKeys(), 0);

        return [
            ...$none,
            ...array_count_values($parentIds),
        ];
    }

    /**
     * The depth above the top frame of the actor's stack, whichever domain it came from; 0 for an empty stack.
     */
    public function positionOnTop(Actor $actor): FramePosition
    {
        $top = ActorFrame::query()->forActor($actor->getKey())->max('depth');

        return FramePosition::above(Option::fromValue($top)->filter(is_int(...)));
    }

    /**
     * The depth below the bottom frame of the actor's stack, whichever domain it came from; 0 for an empty stack.
     */
    public function positionUnder(Actor $actor): FramePosition
    {
        $bottom = ActorFrame::query()->forActor($actor->getKey())->min('depth');

        return FramePosition::below(Option::fromValue($bottom)->filter(is_int(...)));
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
     * The state nearest the top of the actor's stack that fills the contract; none when no state there does.
     *
     * @template TContract of object
     *
     * @param  Actor  $actor
     * @param  class-string<TContract>  $contract
     * @return Option<TContract>
     */
    public function findState(Actor $actor, string $contract): Option
    {
        foreach ($this->framesOf($actor) as $frame) {
            $class = $this->types->classOf($frame->type);

            if (Reflector::isStrictSubtype($class, $contract)) {
                return new Some($this->builder->build($class, $frame->data, $frame->actor_id));
            }
        }

        return None::create();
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
     * The frames top first with each state that stands beside its parent moved to just before that parent, newest first.
     *
     * @param  list<ActorFrame>  $frames
     * @return list<ActorFrame>
     */
    private function besideParentsPlaced(array $frames): array
    {
        $frameIds = array_map(static fn (ActorFrame $frame): string => $frame->id, $frames);
        $besideParent = array_fill_keys($frameIds, []);
        $placed = [];

        foreach ($frames as $frame) {
            if ($this->standsBesideParent($frame)) {
                $besideParent[$frame->parent_id->get()][] = $frame;

                continue;
            }

            $placed[] = $frame;
        }

        $groups = array_map($this->withBesideChildren(?, $besideParent), $placed);

        return array_merge(...$groups);
    }

    /**
     * The frame with the frames that stand beside it before it, each with its own in turn.
     *
     * @param  ActorFrame  $frame
     * @param  array<string, list<ActorFrame>>  $besideParent
     * @return list<ActorFrame>
     */
    private function withBesideChildren(ActorFrame $frame, array $besideParent): array
    {
        $groups = [];

        foreach ($besideParent[$frame->id] as $child) {
            $groups[] = $this->withBesideChildren($child, $besideParent);
        }

        return [
            ...array_merge(...$groups),
            $frame,
        ];
    }

    /**
     * Whether the frame came from another and its state stands beside that state rather than on top.
     */
    private function standsBesideParent(ActorFrame $frame): bool
    {
        $class = $this->types->classOf($frame->type);

        return $frame->parent_id->isDefined() && $this->types->declarationOf($class)->isBesideParent;
    }

    /**
     * The id of the frame the frame came from, as a list; empty for a frame no other frame yielded.
     *
     * @param  ActorFrame  $frame
     * @return list<string>
     */
    private static function parentIdsOf(ActorFrame $frame): array
    {
        return [
            ...$frame->parent_id,
        ];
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
        $isFromPassedOver = $frame->parent_id->filter(in_array(?, $passedOver, true))->isDefined();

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
