<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerAnswerType;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use Generator;

#[AtomicChildren('The draw commits with the deal.')]
final class AtomicDrawHandler implements CommandHandler
{
    public function handle(CardCommand $command): Generator
    {
        yield new DrawCardCommand();

        return 'drawn';
    }
}
