<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\HandOverExtensionRemoval;

use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Dto\HandedOverRemoval;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\PendingExtensionChange;

#[Handles(HandOverExtensionRemovalCommand::class)]
final readonly class HandOverExtensionRemovalHandler extends CommandHandler
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * Uses up the yes and gives what the updater needs.
     */
    public function handle(HandOverExtensionRemovalCommand $command, Extension $extension): HandedOverRemoval
    {
        PendingExtensionChange::pickUp($command->changeId, $extension->id, $command->now);

        return $extension->handOverRemoval($command->now, $this->owners);
    }
}
