<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use Domain\Core\Inboxes\Enums\Reaction;

/**
 * A reaction an actor gave a message, as other domains get it.
 */
interface MessageReactionContract extends ApiRecord
{
    /**
     * The actor who gave it.
     */
    public string $actorId { get; }

    /**
     * Which reaction it is.
     */
    public Reaction $reaction { get; }
}
