<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Data\BundleManifestData;

/**
 * The exact commit and verified manifest of a prepared branch bundle.
 */
final class PackedBundle extends JournalDto
{
    public function __construct(public readonly string $commit, public readonly BundleManifestData $manifest) {}

    /**
     * Whether this is the requested commit, which may be abbreviated.
     */
    public function matches(string $revision): bool
    {
        return str_starts_with($this->commit, strtolower($revision));
    }
}
