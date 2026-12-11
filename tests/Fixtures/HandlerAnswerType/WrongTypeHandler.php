<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAnswerType;

use App\Deprecated\Bus\Contracts\CommandHandler;

final class WrongTypeHandler implements CommandHandler
{
    public function handle(CardCommand $command): int
    {
        return 3;
    }
}
