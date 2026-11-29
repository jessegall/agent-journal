<?php

declare(strict_types=1);

namespace App\Contracts\Events;

/**
 * A fact about one user's own rows: the page change it causes reaches only that user.
 */
interface UserScopedFact extends Event
{
    /**
     * The user who may hear the fact.
     */
    public string $ownerId { get; }
}
