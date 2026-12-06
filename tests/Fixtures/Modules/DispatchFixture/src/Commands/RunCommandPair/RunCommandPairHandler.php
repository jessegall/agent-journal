<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair;

use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use Generator;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;
use Tests\Fixtures\Modules\DispatchFixture\Events\DispatchResultProduced;
use Tests\Fixtures\Modules\DispatchFixture\Exceptions\CommandPairFailed;

final class RunCommandPairHandler implements CommandHandler
{
    /**
     * @return Generator<int, ReadDispatchResultCommand|AfterCommit, string, list<string>>
     */
    public function handle(RunCommandPairCommand $command): Generator
    {
        $first = (yield from Child::run(new ReadDispatchResultCommand($command->deck)))->get();

        yield new DispatchResultProduced($first)->afterCommit();
        $second = (yield from Child::run(new ReadDispatchResultCommand($command->deck)))->get();

        yield new DispatchResultProduced($second)->afterCommit();

        if ($command->fails) {
            throw CommandPairFailed::afterTheSecondDispatch();
        }

        return [$first, $second];
    }
}
