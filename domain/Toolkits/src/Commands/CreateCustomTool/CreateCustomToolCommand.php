<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateCustomTool;

use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\CreateCustomToolData;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Adds a missing tool of a few Dockerfile lines to the catalogue, as a toolkit of its own under Custom.
 *
 * @extends CatalogueCommand<ToolkitEntryResource>
 */
final readonly class CreateCustomToolCommand extends CatalogueCommand
{
    public function __construct(public CreateCustomToolData $data) {}
}
