<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Drivers\Contracts\WebAccess;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * Keeps an agent from the web when a profile that holds it, offered or hidden, does not allow it.
 */
final readonly class ProfileWebAccess implements WebAccess
{
    public function __construct(private HoldingProfiles $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allowsWeb(string $actorId): bool
    {
        return array_all(
            $this->profiles->holding($actorId),
            static fn (Profile $profile): bool => $profile->access->allowsWeb(),
        );
    }
}
