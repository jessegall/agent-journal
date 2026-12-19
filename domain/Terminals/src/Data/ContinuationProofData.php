<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\CommandData;

/**
 * What a terminal shows to take up a chat its owner allowed: the digest of the secret it requested with, and the version of
 * the chat it showed.
 */
final class ContinuationProofData extends CommandData
{
    public function __construct(
        public readonly string $secretDigest,
        public readonly int $version,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $secretDigest, int $version): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
