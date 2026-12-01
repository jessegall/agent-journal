<?php

declare(strict_types=1);

namespace App\Connections\Data;

use Spatie\LaravelData\Data;

/**
 * The fields of a grant as the cipher seals them, read back after it opened them.
 */
final class SealedGrantData extends Data
{
    /**
     * @param  list<string>  $scopes
     */
    public function __construct(
        public readonly string $accessToken,
        public readonly string|null $refreshToken,
        public readonly int $expiresAt,
        public readonly array $scopes,
    ) {}
}
