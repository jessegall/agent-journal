<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult;

use App\Deprecated\Bus\Contracts\CommandHandler;

final class ReadDispatchResultHandler implements CommandHandler
{
    public function handle(ReadDispatchResultCommand $command): string
    {
        return "card from {$command->deck}";
    }
}
