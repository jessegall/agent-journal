<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Dtos;

use App\Deprecated\Installation\Enums\InstallationServiceType;
use Spatie\LaravelData\Dto;
use App\Deprecated\Installation\Dtos\ServiceStatus;
use App\Deprecated\Installation\Dtos\InstallationFailure;

/**
 * One configured service of the installation as the updater last saw it: healthy, or failing with what is wrong.
 *
 * @deprecated
 */
final class InstallationService extends Dto
{
    public string $name {
        get => $this->status->name;
    }

    public function __construct(
        public readonly ServiceStatus $status,
        public readonly InstallationServiceType $type,
        public readonly InstallationFailure|null $failure = null,
    ) {}

    /**
     * Whether the supervisor gave up on it: failing with every try spent, the state that opens a problem.
     */
    public function isGivenUp(): bool
    {
        return $this->failure?->isExhausted === true;
    }
}
