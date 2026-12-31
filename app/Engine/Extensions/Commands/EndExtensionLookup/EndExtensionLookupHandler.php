<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\EndExtensionLookup;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Events\ExtensionFetchChanged;
use Generator;

#[Handles(EndExtensionLookupCommand::class)]
final readonly class EndExtensionLookupHandler extends CommandHandler
{
    /**
     * Raises the change of the user's look.
     *
     * @param  EndExtensionLookupCommand  $command
     * @return Generator<int, ExtensionFetchChanged, mixed, null>
     */
    public function handle(EndExtensionLookupCommand $command): Generator
    {
        yield new ExtensionFetchChanged($command->actorId);

        return null;
    }
}
