<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus as Commands;
use App\Bus\Contracts\CommandHandler;

final class ManualChild implements CommandHandler
{
    public function handle(Command $child, Commands $gateway): mixed
    {
        return $gateway->run($child);
    }
}
