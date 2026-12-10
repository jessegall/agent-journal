<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Deprecated\Sessions\Contracts\SessionRevisionRevoked;
use App\Deprecated\Sessions\Support\StartProfileKey;

/**
 * A profile's revision was retired exactly: its sessions are refused new turns. Raised once by the retirement's own
 * row, and delivered after its transaction commits.
 *
 * @deprecated
 */
final readonly class ProfileRevisionRevoked implements ProfileEvent, SessionRevisionRevoked
{
    public function __construct(
        public StartProfileKey $key,
        public int $revision,
        public string $revisionReference,
    ) {}
}
