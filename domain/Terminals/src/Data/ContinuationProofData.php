<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;

/**
 * What a terminal shows to take up a chat its owner allowed: the digest of the secret it requested with, and the version of
 * the chat it showed.
 */
final class ContinuationProofData extends JournalData
{
    public function __construct(
        public readonly string $secretDigest,
        public readonly int $version,
    ) {}
}
