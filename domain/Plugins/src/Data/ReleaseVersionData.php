<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;

/**
 * One side of a comparison of releases: the version and the digest that pins its exact copy.
 */
final class ReleaseVersionData extends JournalData
{
    public function __construct(public readonly string $version, public readonly string $digest) {}
}
