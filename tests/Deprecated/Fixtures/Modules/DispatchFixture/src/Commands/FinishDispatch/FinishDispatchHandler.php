<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;

final class FinishDispatchHandler implements CommandHandler
{
    /**
     * @return Generator<int, never, never, ReadDispatchResultCommand>
     */
    public function handle(FinishDispatchCommand $command): Generator
    {
        yield from [];

        return new ReadDispatchResultCommand($command->deck);
    }
}
