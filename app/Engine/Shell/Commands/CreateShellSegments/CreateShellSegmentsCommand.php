<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateShellSegments;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;

/**
 * Keeps the wrapped segments of an actor's shell tool call, so their times can be recorded as they run.
 */
final readonly class CreateShellSegmentsCommand extends Command implements AuthenticatedCommand
{
    /**
     * @param  list<WrappedSegmentData>  $segments
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public string $toolCallId,
        public array $segments,
    ) {}
}
