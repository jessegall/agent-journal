<?php

declare(strict_types=1);

namespace App\Projects\Commands\SettleProjectFolder;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Projects\Data\ProjectFolderReceiptData;
use App\Support\Command;

/**
 * The queue worker settles a folder's preparation with the project manager's receipt: ready when the folder was
 * verified and can be read, failed with the diagnostic otherwise; a receipt of another operation or generation
 * changes nothing.
 *
 * @extends Command<null>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class SettleProjectFolderCommand extends Command
{
    public function __construct(public ProjectFolderReceiptData $receipt) {}
}
