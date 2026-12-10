<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Agents;

/**
 * The session a caller's credential names, by the digest of its token.
 *
 * @deprecated
 */
final readonly class SessionCredentialSelection
{
    public function __construct(public string $digest) {}
}
