<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\HandOverExtensionFiles;

use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Dto\HandedOverExtension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\Models\PendingExtensionChange;
use App\Engine\Options\Option;

#[Handles(HandOverExtensionFilesCommand::class)]
final readonly class HandOverExtensionFilesHandler extends CommandHandler
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * Uses up the yes and gives what the updater needs.
     */
    public function handle(HandOverExtensionFilesCommand $command, ExtensionVersion $version): HandedOverExtension
    {
        $handed = $version->handOver($command->now, $this->owners);

        $pending = PendingExtensionChange::query()->forTarget($version->id)->first();

        foreach (Option::fromValue($pending) as $change) {
            $change->handedOver($command->now);
        }

        return $handed;
    }
}
