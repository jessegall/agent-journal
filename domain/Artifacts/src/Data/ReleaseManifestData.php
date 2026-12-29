<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;

/**
 * The manifest of what a public copy holds.
 */
final class ReleaseManifestData extends JournalData
{
    /**
     * @param  string  $manifestHash
     */
    public function __construct(public readonly string $manifestHash) {}
}
