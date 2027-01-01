<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Inboxes\Contracts\TaggedReplyLimit;
use Domain\JournalLinks\States\OutsiderTurnState;
use Override;

/**
 * Lets the reply tags of an agent that is held to talking write only in the chat it is held in.
 */
final readonly class HeldReplyLimit implements TaggedReplyLimit
{
    public function __construct(private KnownFrameReader $frames, private ActorResolver $actors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allows(string $writerId, string $inboxId): bool
    {
        $states = $this->frames->statesLike($this->actors->actorOf($writerId), OutsiderTurnState::class);

        return array_all(
            $states,
            static fn (object $state): bool => ! $state instanceof OutsiderTurnState
                || $state->inboxId === $inboxId
                || ! $state->isHeldToTalk(),
        );
    }
}
