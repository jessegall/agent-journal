<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Dtos;

use App\Deprecated\Installation\Enums\InstallationFaultCode;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Dto;

/**
 * What is wrong with a failing installation service: its code, when it was first seen failing, the supervisor's
 * tries, whether they ran out, and the exit status when one was reported.
 *
 * @deprecated
 */
final class InstallationFailure extends Dto
{
    public function __construct(
        public readonly InstallationFaultCode $code,
        public readonly string $sinceAt,
        public readonly int $attempts,
        public readonly bool $isExhausted,
        public readonly int|null $exitStatus = null,
    ) {}

    /**
     * When the service began to fail, from the snapshot's UTC time.
     */
    public function since(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->sinceAt);
    }
}
