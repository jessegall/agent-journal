<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\StopExtensionLookup;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Jobs\NoteStoppedExtensionLookup;
use App\Engine\Extensions\Jobs\RemoveExtensionLookupContainer;
use Generator;

#[Handles(StopExtensionLookupCommand::class)]
final readonly class StopExtensionLookupHandler extends CommandHandler
{
    /**
     * Notes the stop after the commit, and has the look's container removed from the queue.
     *
     * @param  StopExtensionLookupCommand  $command
     * @return Generator<int, NoteStoppedExtensionLookup|RemoveExtensionLookupContainer, mixed, null>
     */
    public function handle(StopExtensionLookupCommand $command): Generator
    {
        yield new NoteStoppedExtensionLookup($command->authenticatedActorId, $command->asked);

        yield new RemoveExtensionLookupContainer($command->authenticatedActorId, $command->asked);

        return null;
    }
}
