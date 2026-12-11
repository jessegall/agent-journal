<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerNull;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;

/**
 * A generator whose answer is null where it should be void.
 */
final readonly class NullGeneratorHandler implements CommandHandler
{
    /**
     * @return Generator<int, object, mixed, null>
     */
    public function handle(object $command): Generator
    {
        yield $command;

        return null;
    }
}
