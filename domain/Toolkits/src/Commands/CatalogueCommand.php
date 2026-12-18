<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\SerializedCommand;
use Domain\Toolkits\ToolkitsApi;
use Override;

/**
 * A change to the catalogue, run one at a time with every other change to it.
 *
 * @template TReturn = mixed
 *
 * @extends Command<TReturn>
 */
abstract readonly class CatalogueCommand extends Command implements SerializedCommand
{
    #[Override]
    public static function lockName(): string
    {
        return ToolkitsApi::CATALOGUE_LOCK;
    }
}
