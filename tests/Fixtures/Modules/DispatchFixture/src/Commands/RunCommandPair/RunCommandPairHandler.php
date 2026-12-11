<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use Generator;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;
use Tests\Fixtures\Modules\DispatchFixture\Events\DispatchResultProduced;
use Tests\Fixtures\Modules\DispatchFixture\Exceptions\CommandPairFailed;

final class RunCommandPairHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, ReadDispatchResultCommand|AfterCommit, string, list<string>>
     */
    public function handle(RunCommandPairCommand $command): Generator
    {
        $first = (yield from $this->child(new ReadDispatchResultCommand($command->deck)))->get();

        yield $this->afterCommit(new DispatchResultProduced($first));
        $second = (yield from $this->child(new ReadDispatchResultCommand($command->deck)))->get();

        yield $this->afterCommit(new DispatchResultProduced($second));

        if ($command->fails) {
            throw CommandPairFailed::afterTheSecondDispatch();
        }

        return [$first, $second];
    }
}
