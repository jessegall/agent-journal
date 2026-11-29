<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use Generator;

final class YieldedChild implements CommandHandler
{
    /**
     * @return Generator<int, Command<mixed>, mixed, mixed>
     */
    public function handle(Command $child): Generator
    {
        return yield $child;
    }
}
