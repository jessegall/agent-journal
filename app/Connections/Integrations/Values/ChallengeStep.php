<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

use App\Connections\Integrations\CallbackAddress;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Where a browser goes after its handoff on the callback origin: the owner's challenge page, with the attempt's cookie
 * until the attempt expires.
 */
final readonly class ChallengeStep
{
    public function __construct(
        public string $challengeAddress,
        public AttemptCookie $attemptCookie,
        public int $expiresAt,
    ) {}

    /**
     * The attempt's cookie as the callback origin sets it: secure, HTTP only and sent only to the callback paths.
     */
    public function cookie(): Cookie
    {
        return Cookie::create($this->attemptCookie->name(), $this->attemptCookie->browser)
            ->withExpires($this->expiresAt)
            ->withPath(CallbackAddress::PREFIX)
            ->withSecure()
            ->withHttpOnly()
            ->withSameSite(Cookie::SAMESITE_LAX);
    }
}
