<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\TerminalCard;

use App\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\Cards\Commands\DrawCard\DrawCardCommand;

final class TerminalCardHandler implements CommandHandler
{
    /**
     * @return Generator<int, never, never, DrawCardCommand>
     */
    public function handle(TerminalCardCommand $command): Generator
    {
        yield from [];

        return new DrawCardCommand($command->deck);
    }
}
