<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use Domain\Profiles\Attributes\GrantKey;
use Domain\Profiles\Contracts\ProfileGrant;
use Domain\Profiles\Exceptions\ProfileGrantConflict;

/**
 * Every grant the running domains offer to profiles, by its key.
 */
final readonly class ProfileGrantRegistry
{
    public function __construct(private Journal $journal) {}

    /**
     * Each grant by its key.
     *
     * @return array<string, ProfileGrant>
     */
    public function all(): array
    {
        $grants = $this->journal->extensions()->implementing(ProfileGrant::class)
            ->keyedBy(GrantKey::class, 'key', ProfileGrantConflict::twoGrants(...));

        return array_map(static fn (JournalClass $grant): ProfileGrant => $grant->make(), $grants);
    }
}
