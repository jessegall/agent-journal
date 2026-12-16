<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Catalog\InstalledToolkitCatalog;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogCommand;
use Domain\Toolkits\Images\StepRecipeReader;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Filesystem\Filesystem;

/**
 * Installs one of the test catalogues under tests/Fixtures/Catalogs as the release's catalogue, and imports it.
 */
trait UsesTestCatalogs
{
    /**
     * Makes the named test catalogue the one this release ships.
     */
    protected function installCatalog(string $name): void
    {
        $folder = dirname(__DIR__)."/Fixtures/Catalogs/{$name}";
        $catalog = new InstalledToolkitCatalog($this->app->make(Filesystem::class), $this->app->make(EntryReviewer::class), $folder);

        $this->app->instance(InstalledToolkitCatalog::class, $catalog);
        $this->app->instance(StepRecipeReader::class, new StepRecipeReader($this->app->make(Filesystem::class), "{$folder}/steps"));
    }

    /**
     * Installs the named test catalogue and imports it.
     */
    protected function importCatalog(string $name): void
    {
        $this->installCatalog($name);

        $this->dispatch(new ImportToolkitCatalogCommand());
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
     * @return list<string>
     */
    protected function pinsOf(ToolkitEntry $kit, int $number): array
    {
        $links = $kit->firstRevisionsNumbered($number)->get()->definition->typed()->links();

        return array_map(static fn ($link): string => $link->reference->pin(), $links);
    }
}
