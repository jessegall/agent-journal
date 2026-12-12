<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignCommands\Readers;

use App\Engine\Bus\Command;

final readonly class CreateReaderCommand extends Command
{
    public function __construct(public string $shelfId) {}
}
