<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignCommands\Letters;

use App\Engine\Bus\Command;

final readonly class CreateLetterCommand extends Command
{
    public function __construct(public string $shelfId) {}
}
