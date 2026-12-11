<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Commands\PrivateDispatch;

use App\Deprecated\Bus\Contracts\CommandHandler;

final class PrivateDispatchHandler implements CommandHandler
{
    public function handle(PrivateDispatchCommand $command): string
    {
        return "shuffled {$command->deck}";
    }
}
