<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\JournalOwners;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether the signed-in user is an owner, who manages the users.
 */
#[Scoped]
final readonly class OwnerCheck
{
    public function __construct(private CurrentActor $current, private JournalOwners $owners) {}

    /**
     * Whether the current actor is an owner of the journal.
     */
    public function passes(): bool
    {
        return $this->owners->includes($this->current->actor());
    }
}
