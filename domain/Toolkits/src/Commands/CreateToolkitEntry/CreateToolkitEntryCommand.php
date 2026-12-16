<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateToolkitEntry;

use Domain\Toolkits\Commands\CatalogCommand;
use Domain\Toolkits\Data\CreateToolkitEntryData;

/**
 * Creates a local entry of the catalogue.
 */
final readonly class CreateToolkitEntryCommand extends CatalogCommand
{
    public function __construct(
        public CreateToolkitEntryData $data,
    ) {}
}
