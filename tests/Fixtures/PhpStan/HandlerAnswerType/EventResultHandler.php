<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerAnswerType;

use App\Bus\Contracts\CommandHandler;

final class EventResultHandler implements CommandHandler
{
    public function handle(CardCommand $command): CardDrawn
    {
        return new CardDrawn();
    }
}
