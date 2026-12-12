<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateShellSegments;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Segments\ShellSegmentCache;

#[Handles(CreateShellSegmentsCommand::class)]
final readonly class CreateShellSegmentsHandler extends CommandHandler
{
    public function __construct(private ShellSegmentCache $segments) {}

    /**
     * Keeps the tool call's segments and its rewritten line for the actor.
     */
    public function handle(CreateShellSegmentsCommand $command, Actor $actor): void
    {
        $this->segments->register($actor->getKey(), $command->toolCallId, $command->segments);
        $this->segments->rememberLine($actor->getKey(), $command->command, $command->line);
    }
}
