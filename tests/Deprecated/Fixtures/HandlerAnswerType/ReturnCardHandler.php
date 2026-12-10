<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAnswerType;

use App\Deprecated\Bus\Contracts\CommandHandler;

final class ReturnCardHandler implements CommandHandler
{
    public function handle(CardCommand $command): DrawCardCommand
    {
        return new DrawCardCommand();
    }
}
