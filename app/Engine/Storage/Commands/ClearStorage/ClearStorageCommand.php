<?php

declare(strict_types=1);

namespace App\Engine\Storage\Commands\ClearStorage;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Storage\Enums\StorageKind;

/**
 * Clears all of one kind of storage that can be made again.
 *
 * @extends Command<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class ClearStorageCommand extends Command
{
    public function __construct(public StorageKind $kind) {}
}
