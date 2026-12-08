<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleProjectFolder;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Projects\ProjectCommand;

/**
 * The queue worker settles a folder's preparation with the project manager's receipt: ready when the folder was
 * verified and can be read, failed with the diagnostic otherwise; a receipt of another operation or generation
 * changes nothing.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(SettleProjectFolderHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'folder preparation')]
final readonly class SettleProjectFolderCommand extends ProjectCommand
{
    public function __construct(public ProjectFolderReceiptData $receipt) {}
}
