<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseEndedSessionDraft;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use Domain\Documents\DocumentCommand;

/**
 * Closes the draft an agent held in a session that ended: a changed draft becomes the next revision under that agent,
 * an unchanged one leaves none, and one that cannot be saved is kept for recovery. Only the ending of a session runs
 * it, inside the transaction that ends it.
 *
 * @extends DocumentCommand<null>
 */
#[HandledBy(CloseEndedSessionDraftHandler::class)]
final readonly class CloseEndedSessionDraftCommand extends DocumentCommand
{
    public function __construct(public string $agentId, public string $sessionId) {}

    /**
     * The agent whose draft closes, as the author it holds the draft under.
     */
    public function author(): ActorReference
    {
        return ActorReference::forAgent($this->agentId);
    }
}
