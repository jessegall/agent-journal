<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\KeepExtensionTables;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Models\ExtensionVersion;

#[Handles(KeepExtensionTablesCommand::class)]
final readonly class KeepExtensionTablesHandler extends CommandHandler
{
    /**
     * Keeps the list on the version.
     */
    public function handle(KeepExtensionTablesCommand $command, ExtensionVersion $version): ExtensionVersion
    {
        $version->keepTables($command->tables);

        return $version;
    }
}
