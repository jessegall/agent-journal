<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\CommandRequestReceiver;
use App\Engine\States\StateResponse;
use Generator;
use Override;

/**
 * The test domain's root: it counts the boxes that were stocked and starts a box check on the second.
 */
#[State(Actor::class, 'boxes.root', isRoot: true)]
final class BoxRootState extends ActorState implements CommandRequestReceiver
{
    /**
     * The label no box may get.
     */
    public const string REFUSED_LABEL = 'Refused';

    public int $boxesSeen = 0;

    /**
     * How many boxes the actor counted.
     */
    public int $boxesCounted = 0;

    /**
     * Refuses to stock a box with the refused label.
     *
     * @param  Command  $command
     * @return Generator<mixed, StateResponse>
     */
    #[Override]
    public function onCommandRequested(Command $command): Generator
    {
        if ($command instanceof StockBoxCommand && $command->label === self::REFUSED_LABEL) {
            yield StateResponse::deny(self::REFUSED_LABEL);
        }
    }

    /**
     * @param  BoxStocked  $event
     * @return Generator<mixed, BoxValidationState|BoxPackingState|BoxTagState>
     */
    public function onBoxStocked(BoxStocked $event): Generator
    {
        if (str_starts_with($event->label, BoxTagState::PREFIX)) {
            $tag = new BoxTagState();

            $tag->tag = $event->label;

            yield $tag;

            return;
        }

        if ($event->label === BoxPackingState::LABEL) {
            yield new BoxPackingState();

            return;
        }

        $this->boxesSeen++;

        if ($this->boxesSeen === 2) {
            yield new BoxValidationState();
        }
    }

    /**
     * Starts packing for the actor who signed, the only one whose stack gets it.
     *
     * @param  BoxSigned  $event
     * @return Generator<mixed, BoxPackingState>
     */
    #[ForActor('signerId')]
    public function onBoxSigned(BoxSigned $event): Generator
    {
        yield new BoxPackingState();
    }

    /**
     * Starts packing for each actor the box was shared with, the only ones whose stacks get it.
     *
     * @param  BoxShared  $event
     * @return Generator<mixed, BoxPackingState>
     */
    #[ForActor('receiverIds')]
    public function onBoxShared(BoxShared $event): Generator
    {
        yield new BoxPackingState();
    }

    /**
     * Yields the messages of the event.
     *
     * @param  BoxesHandedOver  $event
     * @return list<BusMessage>
     */
    #[ForActor('receiverId')]
    public function onBoxesHandedOver(BoxesHandedOver $event): array
    {
        return $event->yields;
    }

    /**
     * Counts the box and yields the messages of the event, or the event itself when it is repeated.
     *
     * @param  BoxCounted  $event
     * @return Generator<mixed, BusMessage|AtomicCommandBatch>
     */
    #[ForActor('actorId')]
    public function onBoxCounted(BoxCounted $event): Generator
    {
        $this->boxesCounted++;

        if ($event->isRepeated) {
            yield $event;
        } elseif ($event->runsBatch) {
            yield new AtomicCommandBatch((static fn (): Generator => yield from $event->yields)());
        } else {
            yield from $event->yields;
        }
    }
}
