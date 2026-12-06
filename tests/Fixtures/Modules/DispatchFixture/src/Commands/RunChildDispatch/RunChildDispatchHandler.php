<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch;

use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;

final class RunChildDispatchHandler implements CommandHandler
{
    /**
     * @return Generator<int, ReadDispatchResultCommand, string, string>
     */
    public function handle(RunChildDispatchCommand $command): Generator
    {
        $card = (yield from Child::run(new ReadDispatchResultCommand($command->deck)))->get();

        return $card;
    }
}
