<?php

declare(strict_types=1);

namespace App\Stacks;

use App\Asks\Commands\OfferNextAsk\OfferNextAskCommand;
use App\Contracts\Events\Event;
use App\Events\Asks\AskClosed;
use App\Events\Asks\AskEvent;
use App\Events\Asks\AskLevelAssigned;
use App\Models\Asks\AskLevel;
use App\Stacks\Attributes\StateType;
use App\Stacks\Contracts\Work\DurableState;
use App\Stacks\Contracts\Work\UniqueSubjectState;
use App\Stacks\Support\AnswerAskStateReference;
use App\Support\RecordIdentity;
use App\Values\AgentText;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An agent that holds an ask's level and has to answer it. The level stays open until the state receives the ask closed or
 * handed on to another level.
 */
#[StateType(AnswerAskStateReference::class, version: 1)]
final class AnswerAskState extends AgentState implements DurableState, UniqueSubjectState
{
    private bool $isOpen = true;

    public function __construct(
        private readonly string $askId,
        private readonly string $levelId
    ) {}

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(AskLevel::linkType(), $this->levelId);
    }

    public function isFinished(): bool
    {
        return ! $this->isOpen;
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some(AgentText::of('core.asks.waiting'));
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof AskEvent || $event->askId === $this->askId;
    }

    // ----------[ Events ]----------

    /**
     * Its ask closed: the frame settles and the holder is offered the next ask that waits for it.
     */
    public function onAskClosed(AskClosed $event): OfferNextAskCommand
    {
        $this->isOpen = false;

        return new OfferNextAskCommand($this->levelId);
    }

    /**
     * A new level of the same ask hands it on: this level is no longer the one to answer.
     */
    public function onAskLevelAssigned(AskLevelAssigned $event): void
    {
        if ($event->levelId !== $this->levelId) {
            $this->isOpen = false;
        }
    }
}
