<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Enums\InstallationServiceType;

/**
 * One configured service of the installation as the updater last saw it: healthy, or failing with what is wrong.
 */
final readonly class InstallationService
{
    public function __construct(
        public string $name,
        public InstallationServiceType $type,
        public InstallationFailure|null $failure,
    ) {}

    /**
     * Whether the supervisor gave up on it: failing with every try spent, the state that opens a problem.
     */
    public function isGivenUp(): bool
    {
        return $this->failure?->isExhausted === true;
    }
}
