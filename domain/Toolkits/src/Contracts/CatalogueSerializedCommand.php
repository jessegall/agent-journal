<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use App\Engine\Bus\Contracts\SerializedCommand;

/**
 * A command that runs one at a time with every change to the toolkit catalogue.
 */
interface CatalogueSerializedCommand extends SerializedCommand
{
    /**
     * The name of the lock every change to the catalogue waits for.
     */
    public const string LOCK = 'toolkits:catalog';
}
