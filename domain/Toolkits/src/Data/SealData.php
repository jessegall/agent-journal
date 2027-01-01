<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;

/**
 * The seal a published image without one gets.
 */
final class SealData extends JournalData
{
    /**
     * @param  string  $unsealedDigest  the digest of the published image that has no seal
     * @param  string  $imageDigest  the digest of the image with its seal, the same one when it needed nothing more
     * @param  string  $sealDigest
     * @param  string  $sealPaths  the paths the digest was read from, as JSON
     */
    public function __construct(
        public readonly string $unsealedDigest,
        public readonly string $imageDigest,
        public readonly string $sealDigest,
        public readonly string $sealPaths,
    ) {}
}
