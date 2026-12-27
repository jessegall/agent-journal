<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ImportToolkitCatalogue;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Brings the catalogue in line with what this release ships, all of it or nothing.
 *
 * @extends CatalogueCommand<list<ToolkitEntryResource>>
 */
#[InternalCommand]
final readonly class ImportToolkitCatalogueCommand extends CatalogueCommand {}
