<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Room was taken for a file that is being published.
 */
final readonly class ArtifactFileReserved implements BusMessage
{
    public function __construct(public string $fileId, public string $artifactId) {}
}
