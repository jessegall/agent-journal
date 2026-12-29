<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\KeepExtensionTables;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\Resources\ExtensionVersionResource;

/**
 * Keeps which tables and sequences an installed version made, so its data can be counted and deleted without its code.
 *
 * @extends Command<ExtensionVersionResource>
 */
#[InternalCommand]
final readonly class KeepExtensionTablesCommand extends Command
{
    /**
     * @param  string  $versionId
     * @param  list<string>  $tables  the names of the tables and sequences
     */
    public function __construct(
        #[Target(ExtensionVersion::class)]
        public string $versionId,
        public array $tables,
    ) {}
}
