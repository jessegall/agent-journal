<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Enums\InstallationFaultCode;
use App\Problems\Enums\InstallationServiceType;
use Carbon\CarbonImmutable;

/**
 * One configured service of the installation as the updater last saw it: healthy, or failing with its code, the
 * time it was first seen failing, the supervisor's tries and whether they ran out.
 */
final readonly class InstallationService
{
    private function __construct(
        public string $name,
        public InstallationServiceType $type,
        public ?InstallationFaultCode $code,
        public ?CarbonImmutable $since,
        public int $attempts,
        public bool $isExhausted,
        public ?int $exitStatus,
    ) {}

    public static function healthy(string $name, InstallationServiceType $type): self
    {
        return new self($name, $type, null, null, 0, false, null);
    }

    public static function failing(
        string $name,
        InstallationServiceType $type,
        InstallationFaultCode $code,
        CarbonImmutable $since,
        int $attempts,
        bool $isExhausted,
        ?int $exitStatus,
    ): self {
        return new self($name, $type, $code, $since, $attempts, $isExhausted, $exitStatus);
    }

    /**
     * Whether the supervisor gave up on it: failing with every try spent, the state that opens a problem.
     */
    public function isGivenUp(): bool
    {
        return $this->code !== null && $this->isExhausted;
    }
}
