<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\HandOverExtensionRemoval;

use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Dto\HandedOverRemoval;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\PendingExtensionChange;
use App\Engine\Options\Option;

#[Handles(HandOverExtensionRemovalCommand::class)]
final readonly class HandOverExtensionRemovalHandler extends CommandHandler
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * Uses up the yes and gives what the updater needs.
     */
    public function handle(HandOverExtensionRemovalCommand $command, Extension $extension): HandedOverRemoval
    {
        $handed = $extension->handOverRemoval($command->now, $this->owners);

        $pending = PendingExtensionChange::query()->forTarget($extension->id)->first();

        foreach (Option::fromValue($pending) as $change) {
            $change->handedOver($command->now);
        }

        return $handed;
    }
}
