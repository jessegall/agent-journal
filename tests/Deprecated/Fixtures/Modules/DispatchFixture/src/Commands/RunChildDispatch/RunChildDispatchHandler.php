<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;

final class RunChildDispatchHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, ReadDispatchResultCommand, string, string>
     */
    public function handle(RunChildDispatchCommand $command): Generator
    {
        $card = (yield from $this->child(new ReadDispatchResultCommand($command->deck)))->get();

        return $card;
    }
}
