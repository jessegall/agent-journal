<?php

declare(strict_types=1);

namespace Domain\Artifacts\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent stopped while screens of its artifact are not shown.
 */
final readonly class ArtifactLeftBroken implements BusMessage
{
    /**
     * @param  string  $artifactId
     * @param  int  $number
     * @param  string  $userId  the user the artifact is for
     * @param  string  $agentActorId
     * @param  list<string>  $screens
     */
    public function __construct(
        public string $artifactId,
        public int $number,
        public string $userId,
        public string $agentActorId,
        public array $screens,
    ) {}
}
