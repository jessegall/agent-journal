<?php

declare(strict_types=1);

namespace Domain\Artifacts\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;

/**
 * An artifact as other domains get it.
 */
interface ArtifactContract extends ApiRecord
{
    /**
     * The number of its newest version; 0 while nothing was published.
     */
    public int $version { get; }
}
