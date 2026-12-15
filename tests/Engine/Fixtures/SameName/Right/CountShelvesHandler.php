<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures\SameName\Right;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(CountShelvesCommand::class)]
final readonly class CountShelvesHandler extends CommandHandler
{
    public function handle(): int
    {
        return 0;
    }
}
