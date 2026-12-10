<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

/**
 * One GitHub sign-in of one owner in one session: the scope digests the session and the owner, the id is public.
 *
 * @deprecated
 */
final readonly class GithubDeviceAttemptKey
{
    public function __construct(
        public string $scope,
        public string $attemptId,
    ) {}

    public function attemptKey(): string
    {
        return "github-device-attempt:{$this->scope}:{$this->attemptId}";
    }

    public function finishedKey(): string
    {
        return "github-device-finished:{$this->scope}:{$this->attemptId}";
    }

    public function lockKey(): string
    {
        return "github-device-lock:{$this->scope}:{$this->attemptId}";
    }
}
