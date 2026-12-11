<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerNull;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;

/**
 * Answers nothing: no finding.
 */
final readonly class VoidHandler implements CommandHandler
{
    /**
     * @return Generator<int, object, mixed, void>
     */
    public function handle(object $command): Generator
    {
        yield $command;
    }
}
