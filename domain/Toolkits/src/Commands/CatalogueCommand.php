<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\SerializedCommand;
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
    /**
     * The name of the lock every change to the catalogue waits for.
     */
    public const string LOCK = 'toolkits:catalog';

    #[Override]
    public static function lockName(): string
    {
        return self::LOCK;
    }
}
