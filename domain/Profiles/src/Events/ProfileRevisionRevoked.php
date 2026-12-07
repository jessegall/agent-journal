<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionRevisionRevoked;
use App\Sessions\Support\StartProfileKey;

/**
 * A profile's revision was retired exactly: its sessions are refused new turns. Raised once by the retirement's own
 * row, and delivered after its transaction commits.
 */
final readonly class ProfileRevisionRevoked implements ProfileEvent, SessionRevisionRevoked
{
    use DefersUntilCommit;

    public function __construct(
        public StartProfileKey $key,
        public int $revision,
        public string $revisionReference,
    ) {}
}
