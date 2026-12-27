<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ImportToolkitCatalogue;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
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
        $changed = $this->saveChanges();
        $retired = $this->retireEntries();

        return [...$changed, ...$retired];
    }

    /**
     * Saves each change of the release as a new shipped entry, or as the next revision of the one it replaces.
     *
     * @return list<ToolkitEntry>
     */
    private function saveChanges(): array
    {
        $changed = [];

        foreach ($this->catalogue->reviewInstalledRelease() as $change) {
            if ($change->previous->isEmpty()) {
                $changed[] = ToolkitEntry::createShipped($change->review);

                continue;
            }

            $entry = $change->previous->get();

            $entry->releaseRevision($change->review);

            $changed[] = $entry;
        }

        return $changed;
    }

    /**
     * Withdraws the shipped entries the release no longer ships.
     *
     * @return list<ToolkitEntry>
     */
    private function retireEntries(): array
    {
        $retired = [];

        foreach ($this->catalogue->retiredEntries() as $entry) {
            $entry->retire();

            $retired[] = $entry;
        }

        return $retired;
    }
}
