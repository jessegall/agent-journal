<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use SensitiveParameter;
use Spatie\LaravelData\Data;

final class GithubDeviceAttempt extends Data
{
    public function __construct(
        #[SensitiveParameter]
        public readonly string $deviceCode,
        public readonly int $expiresAt,
        public readonly int $checkAt,
        public readonly int $waitSeconds,
    ) {}

    public function withCheckAt(int $now, int $waitSeconds): self
    {
        return self::from([
            'deviceCode' => $this->deviceCode,
            'expiresAt' => $this->expiresAt,
            'checkAt' => $now + $waitSeconds,
            'waitSeconds' => $waitSeconds,
        ]);
    }
}
