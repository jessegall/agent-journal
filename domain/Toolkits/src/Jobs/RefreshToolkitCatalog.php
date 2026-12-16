<?php

declare(strict_types=1);

namespace Domain\Toolkits\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Toolkits\Catalog\InstalledToolkitCatalog;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogCommand;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Imports the catalogue this release ships once after it was installed, updated or switched on again, and skips the
 * minutes after that while the release stays the same.
 */
final class RefreshToolkitCatalog implements BusMessage, ShouldQueue
{
    private const string IMPORTED_DIGEST = 'toolkits.imported_catalog_digest';

    /**
     * Imports the release's catalogue when its digest is not the one imported last, and notes the digest after.
     */
    public function handle(InstalledToolkitCatalog $catalog, CommandBus $commands, Repository $cache): void
    {
        $digest = $catalog->digest();

        if ($cache->get(self::IMPORTED_DIGEST) === $digest) {
            return;
        }

        $commands->dispatch(new ImportToolkitCatalogCommand());

        $cache->forever(self::IMPORTED_DIGEST, $digest);
    }
}
