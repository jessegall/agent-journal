<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands;

use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Command;
use Domain\Toolkits\ToolkitsDomain;

/**
 * A change to the catalogue, run one at a time with every other change to it.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
#[SerializedBy(ToolkitsDomain::class)]
abstract readonly class CatalogueCommand extends Command {}
