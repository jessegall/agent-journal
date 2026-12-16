<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ImportToolkitCatalog;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalog\InstalledToolkitCatalog;
use Domain\Toolkits\Models\ToolkitEntry;

#[Handles(ImportToolkitCatalogCommand::class)]
final readonly class ImportToolkitCatalogHandler extends CommandHandler
{
    public function __construct(private InstalledToolkitCatalog $catalog) {}

    /**
     * Saves each entry the release adds or changes in its order, and withdraws the shipped entries it no longer ships.
     *
     * @return list<ToolkitEntry>
     */
    public function handle(): array
    {
        $changed = [];

        foreach ($this->catalog->reviewInstalledRelease() as $change) {
            $changed[] = $change->save();
        }

        foreach ($this->catalog->withdrawnEntries() as $entry) {
            $entry->withdraw();

            $changed[] = $entry;
        }

        return $changed;
    }
}
