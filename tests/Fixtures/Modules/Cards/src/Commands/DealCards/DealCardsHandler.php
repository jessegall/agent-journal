<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\DealCards;

use App\Bus\Results\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\Cards\Commands\DrawCard\DrawCardCommand;
use Tests\Fixtures\Modules\Cards\Events\CardPlaced;
use Tests\Fixtures\Modules\Cards\Exceptions\DealFailed;

final class DealCardsHandler implements CommandHandler
{
    /**
     * @return Generator<int, DrawCardCommand|AfterCommit, string, list<string>>
     */
    public function handle(DealCardsCommand $command): Generator
    {
        $first = yield new DrawCardCommand($command->deck);

        yield new AfterCommit(new CardPlaced($first));
        $second = yield new DrawCardCommand($command->deck);

        yield new AfterCommit(new CardPlaced($second));

        if ($command->fails) {
            throw DealFailed::afterTheSecondCard();
        }

        return [$first, $second];
    }
}
