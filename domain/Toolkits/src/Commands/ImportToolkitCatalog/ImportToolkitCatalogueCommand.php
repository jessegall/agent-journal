<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ImportToolkitCatalog;

use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Brings the catalogue in line with what this release ships, all of it or nothing.
 *
 * @extends CatalogueCommand<list<ToolkitEntryResource>>
 */
final readonly class ImportToolkitCatalogueCommand extends CatalogueCommand implements InternalCommand {}
