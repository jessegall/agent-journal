<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use SensitiveParameter;
use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class GithubDeviceAttempt extends Data
{
    public function __construct(
        #[SensitiveParameter]
        public readonly string $deviceCode,
        public readonly int $expiresAt,
        public readonly int $pollAt,
        public readonly int $waitSeconds,
    ) {}

    /**
     * The seconds until GitHub's code expires, counted from the server clock's now.
     */
    public function secondsLeft(int $now): int
    {
        return $this->expiresAt - $now;
    }

    public function withPollAt(int $now, int $waitSeconds): self
    {
        return self::from([
            'deviceCode' => $this->deviceCode,
            'expiresAt' => $this->expiresAt,
            'pollAt' => $now + $waitSeconds,
            'waitSeconds' => $waitSeconds,
        ]);
    }
}
