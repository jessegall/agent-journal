<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Data\BundleManifestData;

/**
 * The verified contents of the ignored files reserved for one reader.
 */
final class PackedPrivateFiles extends JournalDto
{
    public function __construct(public readonly BundleManifestData $manifest) {}
}
