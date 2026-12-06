<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Data\Casts\LowercaseCast;
use App\Drivers\DriverKey;
use App\Profiles\ProfileKey;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Dto;

final class AgentStartConfiguration extends Dto
{
    public function __construct(
        #[Required, Max(64)]
        public readonly DriverKey $driver,
        #[Required, Ulid, WithCast(LowercaseCast::class)]
        public readonly string $accountId,
        #[Required, Max(128)]
        public readonly string $model,
        #[Required, Max(32)]
        public readonly string $effort,
        #[Required, Max(100)]
        public readonly ProfileKey $profileKey,
    ) {}
}
