<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Profiles\ProfileKey;
use App\Sessions\Contracts\SessionRevisionRevoked;

/**
 * A profile's revision was retired exactly: its sessions are refused new turns. Raised once by the retirement's own
 * row, and delivered after its transaction commits.
 */
final readonly class ProfileRevisionRevoked implements ProfileEvent, SessionRevisionRevoked
{
    use DefersUntilCommit;

    public function __construct(
        public ProfileKey $key,
        public int $revision,
        public string $revisionReference,
    ) {}
}
