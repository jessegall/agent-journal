<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Attributes\State;
use App\Engine\States\Dto\FramePosition;
use App\Engine\States\Dto\KnownStack;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Reads the frames of an actor's stack whose states a running domain registers, and builds their states.
 */
final readonly class KnownFrameReader implements Contracts\KnownFrameReader
{
    public function __construct(
        private StateTypeRegistry $types,
        private StateBuilder $builder,
        private StackMemory $memory,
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
        $frames = ActorFrame::query()->forActor($actor->actorId())->topFirst()->get()->reverse();

        return $this->knownAmong($frames->values()->all());
    }

    /**
     * The actor's known frames, with how many frames came from each and the depth above the top one, read once in a
     * transaction while no frame comes or goes.
     */
    public function stackOf(Actor $actor): KnownStack
    {
        return $this->memory->remember($actor->actorId(), fn (): KnownStack => $this->readStack($actor));
    }

    /**
     * The actor's known frames as the database holds them, read in one query.
     */
    private function readStack(Actor $actor): KnownStack
    {
        $frames = ActorFrame::query()->forActor($actor->actorId())->topFirst()->get()->reverse()->values();

        $top = Option::fromValue($frames->last())->map(static fn (ActorFrame $frame): int => $frame->depth);

        $fromBottom = $frames->values()->all();
        $known = $this->knownAmong($fromBottom);
        $childCounts = self::childCountsAmong($fromBottom);

        return new KnownStack($known, $childCounts, FramePosition::above($top));
    }

    /**
     * The depth below the bottom frame of the actor's stack, whichever domain it came from; 0 for an empty stack.
     */
    public function positionUnder(Actor $actor): FramePosition
    {
        $bottom = ActorFrame::query()->forActor($actor->actorId())->min('depth');

        return FramePosition::below(Option::fromValue($bottom)->filter(is_int(...)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function statesOf(Actor $actor): array
    {
        return array_map($this->stateOf(...), $this->framesOf($actor));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holdersOf(string $state, array $actorIds): array
    {
        $type = Reflector::of($state)->attribute(State::class)->name;

        return ActorFrame::query()
            ->forTypes([$type])
            ->forActors($actorIds)
            ->distinct()
            ->textsOf('actor_id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allHoldersOf(string $state): array
    {
        return ActorFrame::query()->forTypes([StateTypeRegistry::nameOfClass($state)])->distinct()->textsOf('actor_id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heldBy(string $state, array $actorIds): array
    {
        $type = StateTypeRegistry::nameOfClass($state);
        $held = [];

        foreach (ActorFrame::query()->forTypes([$type])->forActors($actorIds)->get() as $frame) {
            $found = $this->stateOf($frame);

            if ($found instanceof $state) {
                $held[$frame->actor_id] = $found;
            }
        }

        return $held;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holdersMatching(string $state, array $values): array
    {
        if ($values === []) {
            return [];
        }

        $type = StateTypeRegistry::nameOfClass($state);

        return ActorFrame::query()
            ->forTypes([$type])
            ->where(static function (Builder $either) use ($values): void {
                foreach ($values as $set) {
                    $either->orWhereJsonContains('data', $set);
                }
            })
            ->distinct()
            ->textsOf('actor_id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function canAnswer(string $actorId, HookType $hook): bool
    {
        $frames = ActorFrame::query()
            ->forTypes($this->types->stateNamesHandling($hook))
            ->forActors([$actorId])
            ->get();

        return $frames->contains(fn (ActorFrame $frame): bool => $this->types->answers($this->stateOf($frame), $hook));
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
     * The id of the frame the frame came from, as a list; empty for a frame no other frame yielded.
     *
     * @param  ActorFrame  $frame
     * @return list<string>
     */
    private static function parentIdsOf(ActorFrame $frame): array
    {
        return [...$frame->parent_id];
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
     * How many of the frames came from each of them, by id; 0 for a frame no other came from.
     *
     * @param  list<ActorFrame>  $frames
     * @return array<string, int>
     */
    private static function childCountsAmong(array $frames): array
    {
        $parentIds = array_merge([], ...array_map(self::parentIdsOf(...), $frames));
        $none = array_fill_keys(array_map(static fn (ActorFrame $frame): string => $frame->id, $frames), 0);

        return [...$none, ...array_count_values($parentIds)];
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
