<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

/**
 * The reference of a tunnel's sealed key, with the tunnel it was sealed for.
 */
final readonly class SealedTunnelKey
{
    public function __construct(
        public string $tunnelId,
        public string $reference,
    ) {}
}
