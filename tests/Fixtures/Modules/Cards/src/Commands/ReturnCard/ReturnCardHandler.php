<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Cards\Commands\ReturnCard;

use App\Bus\Contracts\CommandHandler;
use Tests\Fixtures\Modules\Cards\Commands\DrawCard\DrawCardCommand;

final class ReturnCardHandler implements CommandHandler
{
    public function handle(ReturnCardCommand $command): DrawCardCommand
    {
        return new DrawCardCommand($command->deck);
    }
}
