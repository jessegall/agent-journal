<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Toolkits\Catalog\InstalledCatalogueReader;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Imports the catalogue this release ships once after it was installed, updated or switched on again, and skips the
 * minutes after that while the release stays the same.
 */
#[RunEvery(1)]
final class ToolkitCatalogueRefresh implements BusMessage, ShouldQueue
{
    /**
     * The imported digest.
     */
    private const string IMPORTED_DIGEST = 'toolkits.imported_catalog_digest';

    /**
     * Imports the release's catalogue when its digest is not the one imported last, and notes the digest after.
     */
    public function handle(InstalledCatalogueReader $catalogue, CommandBus $commands, Repository $cache): void
    {
        $digest = $catalogue->digest();

        if ($cache->get(self::IMPORTED_DIGEST) === $digest) {
            return;
        }

        $commands->dispatch(new ImportToolkitCatalogueCommand());

        $cache->forever(self::IMPORTED_DIGEST, $digest);
    }
}
