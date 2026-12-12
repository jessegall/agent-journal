<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateShellSegments;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;

/**
 * Keeps the wrapped segments of an actor's shell tool call and the line its command was rewritten to, so the line can
 * be run and the segments' times recorded.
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
        public string $command,
        public string $line,
        public array $segments,
    ) {}
}
