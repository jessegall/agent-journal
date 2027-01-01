<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Images\StepRecipeReader;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Filesystem\Filesystem;

/**
 * Installs one of the test catalogues under tests/Fixtures/Catalogues as the release's catalogue, and imports it.
 */
trait UsesTestCatalogues
{
    /**
     * Makes the named test catalogue the one this release ships.
     */
    protected function installCatalogue(string $name): void
    {
        $folder = dirname(__DIR__)."/Fixtures/Catalogues/{$name}";

        $catalogue = new InstalledCatalogueReader(
            $this->app->make(Filesystem::class),
            $this->app->make(EntryReviewer::class),
            $folder,
        );

        $this->app->scoped(InstalledCatalogueReader::class, static fn (): InstalledCatalogueReader => $catalogue);

        $this->app->instance(
            StepRecipeReader::class,
            new StepRecipeReader($this->app->make(Filesystem::class), "{$folder}/steps"),
        );
    }

    /**
     * Installs the named test catalogue and imports it.
     */
    protected function importCatalogue(string $name): void
    {
        $this->installCatalogue($name);

        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    /**
     * The catalogue entry of the key.
     */
    protected function entryWithKey(string $key): ToolkitEntry
    {
        return ToolkitEntry::query()->withKeys([$key])->sole();
    }

    /**
     * The pins of a kit's revision, written as key@version.
     *
     * @param  ToolkitEntry  $kit
     * @param  int  $number
     * @return list<string>
     */
    protected function pinsOf(ToolkitEntry $kit, int $number): array
    {
        $links = $kit->firstRevisionsNumbered($number)->get()->definition->typed()->links();

        return array_map(static fn ($link): string => $link->reference->pin(), $links);
    }
}
