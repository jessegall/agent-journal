<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Visitors of a link commented on its artifact since the person who shares was last told.
 */
final readonly class ArtifactVisitorsCommented implements BusMessage
{
    /**
     * @param  string  $artifactId
     * @param  string  $userId  the person who shares it
     */
    public function __construct(
        public string $artifactId,
        public string $userId,
    ) {}
}
