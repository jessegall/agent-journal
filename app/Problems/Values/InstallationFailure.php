<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Enums\InstallationFaultCode;
use Carbon\CarbonImmutable;

/**
 * What is wrong with a failing installation service: its code, when it was first seen failing, the supervisor's
 * tries, whether they ran out, and the exit status when one was reported.
 */
final readonly class InstallationFailure
{
    public function __construct(
        public InstallationFaultCode $code,
        public string $sinceAt,
        public int $attempts,
        public bool $isExhausted,
        public int|null $exitStatus,
    ) {}

    /**
     * When the service began to fail, from the snapshot's UTC time.
     */
    public function since(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->sinceAt);
    }
}
