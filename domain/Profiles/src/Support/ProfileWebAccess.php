<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Drivers\Contracts\WebAccess;
use Override;

/**
 * Keeps an agent from the web when a profile that holds it, offered or hidden, does not allow it.
 */
final readonly class ProfileWebAccess implements WebAccess
{
    public function __construct(private AgentAccessReader $access) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allowsWeb(string $actorId): bool
    {
        return $this->access->accessOf($actorId)->allowsWeb();
    }
}
