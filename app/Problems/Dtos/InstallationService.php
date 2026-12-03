<?php

declare(strict_types=1);

namespace App\Problems\Dtos;

use App\Problems\Enums\InstallationServiceType;
use Spatie\LaravelData\Dto;

/**
 * One configured service of the installation as the updater last saw it: healthy, or failing with what is wrong.
 */
final class InstallationService extends Dto
{
    public function __construct(
        public readonly string $name,
        public readonly InstallationServiceType $type,
        public readonly InstallationFailure|null $failure,
        public readonly string|null $role,
        public readonly string $health,
        public readonly string|null $startedAt,
        public readonly int $restarts,
    ) {}

    /**
     * Whether the supervisor gave up on it: failing with every try spent, the state that opens a problem.
     */
    public function isGivenUp(): bool
    {
        return $this->failure?->isExhausted === true;
    }
}
