<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordShellSegments;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;

/**
 * Keeps the wrapped segments of an actor's shell tool call and the line its command was rewritten to, so the line can
 * be run and the segments' times recorded.
 *
 * @extends Command<null>
 */
final readonly class RecordShellSegmentsCommand extends Command
{
    /**
     * @param  string  $actorId
     * @param  string  $toolCallId
     * @param  string  $command
     * @param  string  $line
     * @param  list<WrappedSegmentData>  $segments
     * @param  bool  $isOfSubagent  whether a native child of the actor runs the line
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public string $toolCallId,
        public string $command,
        public string $line,
        public array $segments,
        public bool $isOfSubagent = false,
    ) {}
}
