<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ImportToolkitCatalog;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalog\InstalledCatalogueReader;
use Domain\Toolkits\Models\ToolkitEntry;

#[Handles(ImportToolkitCatalogueCommand::class)]
final readonly class ImportToolkitCatalogueHandler extends CommandHandler
{
    public function __construct(private InstalledCatalogueReader $catalogue) {}

    /**
     * Saves each entry the release adds or changes in its order, and withdraws the shipped entries it no longer ships.
     *
     * @return list<ToolkitEntry>
     */
    public function handle(): array
    {
        $changed = [];

        foreach ($this->catalogue->reviewInstalledRelease() as $change) {
            $changed[] = $change->save();
        }

        foreach ($this->catalogue->retiredEntries() as $entry) {
            $entry->retire();

            $changed[] = $entry;
        }

        return $changed;
    }
}
