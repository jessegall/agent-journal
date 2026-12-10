<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\SettleProjectFolder;

use App\Deprecated\Projects\Data\ProjectFolderReceiptData;
use App\Deprecated\Projects\ProjectCommand;

/**
 * The queue worker settles a folder's preparation with the project manager's receipt: ready when the folder was
 * verified and can be read, failed with the diagnostic otherwise; a receipt of another operation or generation
 * changes nothing.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class SettleProjectFolderCommand extends ProjectCommand
{
    public function __construct(public ProjectFolderReceiptData $receipt) {}
}
