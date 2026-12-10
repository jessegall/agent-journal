<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

/**
 * The share a caller asks for, by the digest of its link token.
 *
 * @deprecated
 */
final readonly class TokenDigestSelection
{
    public function __construct(public string $digest) {}
}
