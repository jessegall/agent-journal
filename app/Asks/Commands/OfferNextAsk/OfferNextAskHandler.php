<?php

declare(strict_types=1);

namespace App\Asks\Commands\OfferNextAsk;

use App\Asks\AskAttention;
use App\Bus\Contracts\CommandHandler;
use App\Models\Asks\AskLevel;

final readonly class OfferNextAskHandler implements CommandHandler
{
    public function __construct(private AskAttention $attention) {}

    public function handle(OfferNextAskCommand $command): void
    {
        $level = AskLevel::query()->whereKey($command->levelId)->sole();
        $this->attention->offerNext($level->actor());
    }
}
