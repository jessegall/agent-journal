<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordShellSegments;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Segments\ShellSegmentCache;

#[Handles(RecordShellSegmentsCommand::class)]
final readonly class RecordShellSegmentsHandler extends CommandHandler
{
    public function __construct(private ShellSegmentCache $segments) {}

    /**
     * Keeps the tool call's segments and its rewritten line for the actor.
     */
    public function handle(RecordShellSegmentsCommand $command): void
    {
        $this->segments->register(
            $command->actorId,
            $command->toolCallId,
            $command->segments,
            $command->isOfSubagent,
        );

        $this->segments->rememberLine($command->actorId, $command->command, $command->line);
    }
}
