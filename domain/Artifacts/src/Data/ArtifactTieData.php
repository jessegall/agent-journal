<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;

/**
 * The version of a design system an artifact is made with.
 */
final class ArtifactTieData extends JournalData
{
    public function __construct(public readonly int $version) {}
}
