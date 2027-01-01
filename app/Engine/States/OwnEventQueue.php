<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\Contracts\OneStackEvent;

/**
 * What the states of one actor yielded in a command, in its order. An event about their own stack waits here for its
 * walk at the end of the command, with everything yielded after it.
 */
final class OwnEventQueue
{
    /**
     * How often an event of one kind is walked at most while one of its kind is walked, that one included.
     */
    private const int WALK_LIMIT = 2;

    /**
     * The first event that waits for its walk, and what was yielded after it.
     *
     * @var list<BusMessage>
     */
    private array $held = [];

    /**
     * The last event of each kind that was raised while one of its kind was walked, by its class.
     *
     * @var array<class-string, OneStackEvent>
     */
    private array $repeated = [];

    /**
     * Whether something was sent on, after which an event about the stack is walked in a command of its own.
     */
    public private(set) bool $hasSent = false;

    /**
     * Whether the stack was walked for an event that waited here.
     */
    public private(set) bool $hasWalked = false;

    /**
     * @param  string  $actorId
     * @param  OwnEventRule  $rule
     * @param  list<class-string>  $walked  the kinds of the events that are walked now, the outermost first
     */
    public function __construct(
        private readonly string $actorId,
        private readonly OwnEventRule $rule,
        private readonly array $walked = [],
    ) {}

    /**
     * Takes what was yielded, and gives what goes on now.
     *
     * @param  BusMessage|AtomicCommandBatch  $yielded
     * @return list<BusMessage|AtomicCommandBatch>
     */
    public function take(BusMessage|AtomicCommandBatch $yielded): array
    {
        // A batch runs at once and may send messages of its own, so what waits goes before it.
        if ($yielded instanceof AtomicCommandBatch) {
            $this->hasSent = true;

            return [...$this->takeHeld(), $yielded];
        }

        $message = $this->withoutRepeat($yielded);

        if ($this->held !== [] || $this->canWalk($message)) {
            $this->held[] = $message;

            return [];
        }

        $this->noteSent($message);

        return [$message];
    }

    /**
     * What waits, in its order, which then waits no longer.
     *
     * @return list<BusMessage>
     */
    public function takeHeld(): array
    {
        $held = $this->held;

        $this->held = [];

        return $held;
    }

    /**
     * The events that are walked once more, after the walk they were raised in.
     *
     * @return list<OneStackEvent>
     */
    public function takeRepeated(): array
    {
        $repeated = array_values($this->repeated);

        $this->repeated = [];

        return $repeated;
    }

    /**
     * Whether the message is an event for this stack that can be walked now, as nothing was sent before it.
     *
     * @param  BusMessage  $message
     * @return bool
     *
     * @phpstan-assert-if-true OneStackEvent $message
     */
    public function canWalk(BusMessage $message): bool
    {
        return ! $this->hasSent && $this->isOwn($message);
    }

    /**
     * Notes that the message goes on. An event the states had already changes nothing for them.
     */
    public function noteSent(BusMessage $message): void
    {
        $isWalked = $message instanceof OneStackEvent && $message->isWalked;

        if (! $isWalked) {
            $this->hasSent = true;
        }
    }

    /**
     * A queue for what the walk of the event yields.
     */
    public function during(OneStackEvent $event): self
    {
        return new self($this->actorId, $this->rule, [...$this->walked, $event::class]);
    }

    /**
     * Notes that an event was walked, and what that walk sent.
     */
    public function noteWalked(self $during): void
    {
        $this->hasWalked = true;
        $this->hasSent = $this->hasSent || $during->hasSent;
    }

    /**
     * The message, or for an event of a kind that is walked now its walked copy, as the event itself waits its turn
     * once.
     */
    private function withoutRepeat(BusMessage $message): BusMessage
    {
        if (! $message instanceof OneStackEvent || ! $this->isOwn($message)) {
            return $message;
        }

        $times = count(array_keys($this->walked, $message::class, true));

        if ($times === 0) {
            return $message;
        }

        if ($times < self::WALK_LIMIT) {
            $this->repeated[$message::class] = $message;
        }

        return $message->walked();
    }

    /**
     * Whether the message is an event that only the states of this actor act on, and that they did not have yet.
     */
    private function isOwn(BusMessage $message): bool
    {
        return $message instanceof OneStackEvent
            && ! $message->isWalked
            && $message->actorId === $this->actorId
            && $this->rule->staysOnOneStack($message::class);
    }
}
