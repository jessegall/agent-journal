<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult;

use App\Deprecated\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;

final class ReturnDispatchResultHandler implements CommandHandler
{
    public function handle(ReturnDispatchResultCommand $command): ReadDispatchResultCommand
    {
        return new ReadDispatchResultCommand($command->deck);
    }
}
