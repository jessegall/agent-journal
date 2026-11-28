<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\DealCards;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use Generator;
use Tests\Fixtures\Modules\Cards\Commands\DrawCard\DrawCardCommand;
use Tests\Fixtures\Modules\Cards\Events\CardDealt;
use Tests\Fixtures\Modules\Cards\Exceptions\DealFailed;

final class DealCardsHandler implements CommandHandler
{
    /**
     * @return Generator<int, DrawCardCommand|AfterCommit, string|null, string>
     */
    public function handle(DealCardsCommand $command): Generator
    {
        $first = yield new DrawCardCommand($command->deck);
        yield new AfterCommit(new CardDealt($first));
        $second = yield new DrawCardCommand($command->deck);
        yield new AfterCommit(new CardDealt($second));

        if ($command->fails) {
            throw DealFailed::afterTheSecondCard();
        }

        return "{$first}, {$second}";
    }
}
