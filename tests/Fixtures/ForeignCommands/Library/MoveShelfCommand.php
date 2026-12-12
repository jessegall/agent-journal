<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignCommands\Library;

use App\Engine\Bus\Command;

final readonly class MoveShelfCommand extends Command
{
    public function __construct(public string $shelfId) {}
}
