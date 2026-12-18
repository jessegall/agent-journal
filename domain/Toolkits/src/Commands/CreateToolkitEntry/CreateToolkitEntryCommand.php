<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateToolkitEntry;

use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Creates a local entry of the catalogue.
 *
 * @extends CatalogueCommand<ToolkitEntryResource>
 */
final readonly class CreateToolkitEntryCommand extends CatalogueCommand
{
    public function __construct(
        public CreateToolkitEntryData $data,
    ) {}
}
