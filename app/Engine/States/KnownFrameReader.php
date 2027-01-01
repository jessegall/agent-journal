<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\SignedInUserReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Dto\FramePosition;
use App\Engine\States\Dto\KnownStack;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Reads the frames of an actor's stack whose states a running domain registers, and builds their states.
 */
#[Scoped]
final readonly class KnownFrameReader implements Contracts\KnownFrameReader
{
    public function __construct(
        private StateTypeRegistry $types,
        private StateBuilder $builder,
        private StackMemory $memory,
        private SignedInUserReader $signedIn,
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
        return $this->stackOf($actor)->frames;
    }

    /**
     * The actor's known frames, with how many frames came from each and the depth above the top one, read once in a
     * transaction.
     */
    public function stackOf(Actor $actor): KnownStack
    {
        return $this->stackFrom($this->memory->remember($actor->actorId(), self::storedFrames($actor, ...)));
    }

    /**
     * The stack these frames make up.
     *
     * @param  list<ActorFrame>  $fromBottom
     * @return KnownStack
     */
    private function stackFrom(array $fromBottom): KnownStack
    {
        $top = Option::fromValue(array_last($fromBottom))->map(static fn (ActorFrame $frame): int => $frame->depth);

        $frames = $this->knownAmong($fromBottom);
        $childCounts = self::childCountsAmong($fromBottom);

        return new KnownStack($frames, $childCounts, FramePosition::above($top));
    }

    /**
     * The depth below the bottom frame of the actor's stack, whichever domain it came from; 0 for an empty stack.
     */
    public function positionUnder(Actor $actor): FramePosition
    {
        foreach ($this->memory->recall($actor->actorId()) as $fromBottom) {
            $bottom = Option::fromValue(array_first($fromBottom));

            return FramePosition::below($bottom->map(static fn (ActorFrame $frame): int => $frame->depth));
        }

        $lowest = ActorFrame::query()->forActor($actor->actorId())->min('depth');

        return FramePosition::below(Option::fromValue($lowest)->filter(is_int(...)));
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
    public function statesLike(Actor $actor, string ...$classes): array
    {
        $types = $this->typesHeldBy($actor, $this->types->stateNamesLike(...array_values($classes)));

        if ($types === []) {
            return [];
        }

        $frames = $this->recalledFor([$actor->actorId()])
            ->map(static fn (KnownStack $stack): array => $stack->framesOfTypes($types))
            ->getOrCall(static fn (): array => ActorFrame::query()
                ->forActor($actor->actorId())
                ->forTypes($types)
                ->topFirst()
                ->get()
                ->all());

        return array_values(array_map($this->stateOf(...), $frames));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function statesLikeEach(array $actorIds, string ...$classes): array
    {
        $types = $this->types->stateNamesLike(...array_values($classes));

        if ($types === [] || $actorIds === []) {
            return [];
        }

        $frames = $this->recalledFor($actorIds)
            ->map(static fn (KnownStack $stack): array => $stack->framesOfTypes($types))
            ->getOrCall(static fn (): array => ActorFrame::query()
                ->forActors($actorIds)
                ->forTypes($types)
                ->topFirst()
                ->orderBy('id')
                ->inParts()
                ->collect()
                ->all());

        $states = [];

        foreach ($frames as $frame) {
            $states[$frame->actor_id][] = $this->stateOf($frame);
        }

        return $states;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holdersOf(string $state, array $actorIds): array
    {
        $type = StateTypeRegistry::nameOfClass($state);

        foreach ($this->recalledFor($actorIds) as $stack) {
            $isHeld = $stack->framesOfType($type) !== [];

            return array_values(array_filter($actorIds, static fn (): bool => $isHeld));
        }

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
    public function batchesOf(string $state): iterable
    {
        $type = StateTypeRegistry::nameOfClass($state);
        $after = new None();

        do {
            $query = ActorFrame::query()->forTypes([$type])->distinct()->orderBy('actor_id')->limit(100);

            foreach ($after as $last) {
                $query->where('actor_id', '>', $last);
            }

            $holders = $query->textsOf('actor_id');

            if ($holders !== []) {
                $after = new Some($holders[array_key_last($holders)]);

                yield $this->statesLikeEach($holders, $state);
            }
        } while (count($holders) === 100);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heldBy(string $state, array $actorIds): array
    {
        $type = StateTypeRegistry::nameOfClass($state);
        $held = [];

        $frames = $this->recalledFor($actorIds)
            ->map(static fn (KnownStack $stack): array => $stack->framesOfType($type))
            ->getOrCall(
                static fn (): array => ActorFrame::query()->forTypes([$type])->forActors($actorIds)->get()->all(),
            );

        foreach ($frames as $frame) {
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
        $types = $this->types->stateNamesHandling($hook);

        $frames = $this->recalledFor([$actorId])
            ->map(static fn (KnownStack $stack): array => $stack->framesOfTypes($types))
            ->getOrCall(
                static fn (): array => ActorFrame::query()->forTypes($types)->forActors([$actorId])->get()->all(),
            );

        return array_any($frames, fn (ActorFrame $frame): bool => $this->types->answers($this->stateOf($frame), $hook));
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
     * The stack this transaction read before of the one actor that is asked about; none for several, or when it read none.
     *
     * @param  list<string>  $actorIds
     * @return Option<KnownStack>
     */
    private function recalledFor(array $actorIds): Option
    {
        if (count($actorIds) !== 1) {
            return new None();
        }

        return $this->memory->recall($actorIds[0])->map($this->stackFrom(...));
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

    /**
     * The actor's frames as they are stored, the bottom one first.
     *
     * @param  Actor  $actor
     * @return list<ActorFrame>
     */
    private static function storedFrames(Actor $actor): array
    {
        return ActorFrame::query()->forActor($actor->actorId())->topFirst()->get()->reverse()->values()->all();
    }

    /**
     * Those of the named states the actor can hold, told apart only for the signed-in user, as that costs no query.
     *
     * @param  Actor  $actor
     * @param  list<string>  $types
     * @return list<string>
     */
    private function typesHeldBy(Actor $actor, array $types): array
    {
        $isUser = $this->signedIn->actingId()->filter(static fn (string $id): bool => $id === $actor->actorId());

        if ($isUser->isDefined()) {
            return $this->types->namesUsersCanHold($types);
        }

        return $types;
    }
}
