<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerAnswerType;

use App\Bus\Contracts\CommandHandler;
use Generator;

final class UnusedDrawHandler implements CommandHandler
{
    public function handle(CardCommand $command): Generator
    {
        yield new DrawCardCommand();

        return 'drawn';
    }
}
