<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\YieldCard;

use App\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\Cards\Commands\DrawCard\DrawCardCommand;

final class YieldCardHandler implements CommandHandler
{
    /**
     * @return Generator<int, DrawCardCommand, string, string>
     */
    public function handle(YieldCardCommand $command): Generator
    {
        $card = yield new DrawCardCommand($command->deck);

        return $card;
    }
}
