<?php

declare(strict_types=1);

namespace App\Projects\Commands\ChooseProjectFolder;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Projects\Policies\ConnectionsPolicy;

/**
 * The owner chose a folder of the journal's own machine as a project: the journal asks for it to be shared and
 * connects it once it is. The Add project dialog and the welcome setup send it; it answers the folder's export id.
 *
 * @extends Command<string>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class ChooseProjectFolderCommand extends Command
{
    public function __construct(public string $path) {}
}
